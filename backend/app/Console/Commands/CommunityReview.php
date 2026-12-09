<?php

namespace App\Console\Commands;

use App\Services\CommunityOperatorAuthorization;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CommunityReview extends Command
{
    protected $signature = 'community:review {action : pending, inspect, approve, reject, verify, unverify, suspend, restore or curate} {id?} {--file= : Curated JSON file, read locally only}';
    protected $description = 'Restricted platform operator community review';

    public function handle(CommunityOperatorAuthorization $authorization): int
    {
        try {
            $operator = $authorization->identity();
            $action = $this->argument('action');
            if ($action === 'pending') {
                $this->table(['ID', 'Submitted'], DB::table('community_submissions')->where('status', 'pending_review')->orderBy('id')->get(['id', 'created_at'])->map(fn ($x) => [$x->id, $x->created_at])->all());
                return self::SUCCESS;
            }
            if ($action === 'inspect') {
                $id = $this->argument('id');
                if (! ctype_digit((string) $id) || (int) $id < 1) throw new \RuntimeException('A valid submission ID is required.');
                $record = DB::table('community_submissions')->where('id', $id)->first(['id', 'name', 'category_id', 'description', 'platform', 'public_url', 'country', 'location', 'language', 'sharing_requirements', 'content_restrictions', 'status']);
                if (! $record) throw new \RuntimeException('Submission not found.');
                $this->line(json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); return self::SUCCESS;
            }
            if (! in_array($action, ['approve', 'reject', 'verify', 'unverify', 'suspend', 'restore', 'curate'], true)) throw new \RuntimeException('Unsupported action.');
            $reason = trim((string) $this->ask('Review rationale (no sensitive information)'));
            if ($reason === '' || mb_strlen($reason) > 2000) throw new \RuntimeException('A review rationale of at most 2000 characters is required.');
            $evidence = null;
            if ($action === 'verify') {
                $evidence = trim((string) $this->ask('Evidence reference (no sensitive information)'));
                if ($evidence === '' || mb_strlen($evidence) > 2048) throw new \RuntimeException('An evidence reference is required.');
            }
            $id = $this->argument('id');
            if ($action !== 'curate' && (! ctype_digit((string) $id) || (int) $id < 1)) throw new \RuntimeException('A valid record ID is required.');
            if ($action === 'curate') {
                $path = $this->option('file');
                if (! is_string($path) || ! is_file($path) || filesize($path) > 65536) throw new \RuntimeException('A local JSON file under 64 KiB is required.');
                $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
                $rules = ['name' => 'required|string|max:255', 'category_id' => 'required|integer|exists:community_categories,id', 'platform' => 'required|string|max:100', 'public_url' => 'required|string|max:2048|url:https', 'source_name' => 'required|string|max:255', 'source_url' => 'required|string|max:2048|url:https', 'last_reviewed_at' => 'required|date_format:Y-m-d|before_or_equal:today', 'description' => 'nullable|string|max:5000', 'country' => 'nullable|string|max:100', 'location' => 'nullable|string|max:255', 'language' => 'nullable|string|max:100', 'sharing_requirements' => 'nullable|string|max:5000', 'content_restrictions' => 'nullable|string|max:5000'];
                if (! is_array($data) || array_diff(array_keys($data), array_keys($rules))) throw new \RuntimeException('Unexpected curated fields.');
                $data = Validator::make($data, $rules)->validate();
                $communityId = DB::transaction(function () use ($data, $operator, $reason) {
                    $id = DB::table('communities')->insertGetId(array_merge($data, ['verification_status' => 'unverified', 'listing_status' => 'available', 'created_at' => now(), 'updated_at' => now()]));
                    $this->event($operator, 'curate', null, $id, null, 'available', $reason, null); return $id;
                });
                $this->info('Created unverified community '.$communityId); return self::SUCCESS;
            }
            DB::transaction(function () use ($action, $id, $operator, $reason, $evidence) {
                if (in_array($action, ['approve', 'reject'], true)) {
                    $submission = DB::table('community_submissions')->where('id', $id)->lockForUpdate()->first();
                    if (! $submission || $submission->status !== 'pending_review') throw new \RuntimeException('Submission is not pending.');
                    $communityId = null;
                    if ($action === 'approve') {
                        $fields = ['name', 'category_id', 'description', 'platform', 'public_url', 'country', 'location', 'language', 'sharing_requirements', 'content_restrictions'];
                        $data = []; foreach ($fields as $field) $data[$field] = $submission->$field;
                        $communityId = DB::table('communities')->insertGetId(array_merge($data, ['verification_status' => 'unverified', 'listing_status' => 'available', 'last_reviewed_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]));
                    }
                    $status = $action === 'approve' ? 'approved' : 'rejected';
                    DB::table('community_submissions')->where('id', $id)->update(['status' => $status, 'published_community_id' => $communityId, 'updated_at' => now()]);
                    $this->event($operator, $action, (int) $id, $communityId, 'pending_review', $status, $reason, null); return;
                }
                $community = DB::table('communities')->where('id', $id)->lockForUpdate()->first();
                if (! $community) throw new \RuntimeException('Community not found.');
                $field = in_array($action, ['verify', 'unverify'], true) ? 'verification_status' : 'listing_status';
                $value = ['verify' => 'verified', 'unverify' => 'unverified', 'suspend' => 'suspended', 'restore' => 'available'][$action];
                if ($community->$field === $value) throw new \RuntimeException('No status change.');
                DB::table('communities')->where('id', $id)->update([$field => $value, 'last_reviewed_at' => now()->toDateString(), 'updated_at' => now()]);
                $this->event($operator, $action, null, (int) $id, $community->$field, $value, $reason, $evidence);
            });
            $this->info('Review recorded.'); return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error('Community review failed: '.$error->getMessage()); return self::FAILURE;
        }
    }

    private function event(string $operator, string $action, ?int $submission, ?int $community, ?string $before, string $after, string $reason, ?string $evidence): void
    {
        DB::table('community_review_events')->insert(['submission_id' => $submission, 'community_id' => $community, 'operator_identity' => $operator, 'action' => $action, 'before_status' => $before, 'after_status' => $after, 'reason' => $reason, 'evidence_reference' => $evidence, 'reviewed_on' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
    }
}
