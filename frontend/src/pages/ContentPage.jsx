import { useEffect, useState } from "react";
import { Link, useNavigate, useLocation } from "react-router-dom";
import { request } from "../services/api";

const apiBase = (import.meta.env.VITE_API_BASE_URL || "/api").replace(
  /\/$/,
  "",
);
const input =
  "mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm";
const button =
  "inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50";
const secondary =
  "inline-flex rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700";

function Media({ post, asset, church, token, thumbnail = false }) {
  const [url, setUrl] = useState("");
  useEffect(() => {
    const controller = new AbortController();
    let objectUrl;
    fetch(`${apiBase}/churches/${church}/content/${post}/media/${asset.id}`, {
      headers: { Authorization: `Bearer ${token}` },
      signal: controller.signal,
    })
      .then((response) => {
        if (!response.ok) throw new Error("Media unavailable");
        return response.blob();
      })
      .then((blob) => {
        objectUrl = URL.createObjectURL(blob);
        setUrl(objectUrl);
      })
      .catch(() => {});
    return () => {
      controller.abort();
      if (objectUrl) URL.revokeObjectURL(objectUrl);
    };
  }, [post, asset.id, church, token]);
  if (!url)
    return (
      <span className="text-xs text-slate-500">
        Media unavailable or loading
      </span>
    );
  return asset.mime.startsWith("image/") ? (
    <img
      src={url}
      alt="Post attachment"
      className="max-h-48 max-w-full rounded-lg object-contain"
    />
  ) : (
    <video
      src={url}
      controls={!thumbnail}
      aria-label={thumbnail ? "Video thumbnail" : "Post video"}
      className="max-h-48 max-w-full"
    />
  );
}

function LocalMedia({ file }) {
  const [url, setUrl] = useState("");
  useEffect(() => {
    const objectUrl = URL.createObjectURL(file);
    queueMicrotask(() => setUrl(objectUrl));
    return () => URL.revokeObjectURL(objectUrl);
  }, [file]);
  if (!url) return null;
  return file.type.startsWith("image/") ? (
    <img
      src={url}
      alt="Selected attachment preview"
      className="max-h-48 max-w-full rounded-lg object-contain"
    />
  ) : file.type === "video/mp4" ? (
    <video src={url} controls className="max-h-48 max-w-full" />
  ) : (
    <span>{file.name}</span>
  );
}

export function ContentPage({ session }) {
  const church = session.churches[0],
    navigate = useNavigate(),
    location = useLocation();
  const route = location.pathname.split("/").filter(Boolean).slice(2);
  const id = route[0] && route[0] !== "new" ? route[0] : null;
  const editing = route[0] === "new" || route[1] === "edit";
  const root = `/churches/${church?.id}/content`;
  const [items, setItems] = useState(null),
    [post, setPost] = useState(null),
    [categories, setCategories] = useState([]);
  const [status, setStatus] = useState("all"),
    [page, setPage] = useState(1),
    [reload, setReload] = useState(0);
  const [error, setError] = useState(""),
    [busy, setBusy] = useState(false);
  const [form, setForm] = useState({
    title: "",
    caption: "",
    category_id: "",
    tags: "",
  });
  const [files, setFiles] = useState([]),
    [removed, setRemoved] = useState([]);
  const canManage = ["owner", "admin"].includes(church?.pivot?.role);
  const canEdit =
    post &&
    (canManage ||
      (church?.pivot?.role === "member" &&
        post.author_id === session.user.id &&
        post.status === "draft"));
  const canDuplicate =
    post &&
    (canManage ||
      (church?.pivot?.role === "member" && post.author_id === session.user.id));
  useEffect(() => {
    if (!church?.id) return;
    let live = true;
    queueMicrotask(() => {
      if (live) {
        setError("");
        setPost(null);
        setItems(null);
        setFiles([]);
        setRemoved([]);
        setForm({ title: "", caption: "", category_id: "", tags: "" });
      }
    });
    request(`/churches/${church.id}/content-categories`, {
      token: session.token,
    })
      .then((data) => {
        if (live) setCategories(data);
      })
      .catch((err) => {
        if (live) setError(err.message);
      });
    if (id)
      request(`${root}/${id}`, { token: session.token })
        .then((data) => {
          if (!live) return;
          setPost(data);
          setForm({
            title: data.title,
            caption: data.caption || "",
            category_id: String(data.category_id),
            tags: data.tags.map((tag) => tag.name).join(", "),
          });
        })
        .catch((err) => {
          if (live) setError(err.message);
        });
    else if (!editing)
      request(`${root}?status=${status}&page=${page}`, { token: session.token })
        .then((data) => {
          if (live) setItems(data);
        })
        .catch((err) => {
          if (live) setError(err.message);
        });
    return () => {
      live = false;
    };
  }, [
    church?.id,
    session.token,
    id,
    editing,
    root,
    status,
    page,
    reload,
    church,
  ]);
  if (!church) return <p>No church workspace found.</p>;
  async function save(event) {
    event.preventDefault();
    setBusy(true);
    setError("");
    const body = new FormData();
    if (id) body.append("version", String(post.version));
    body.append("title", form.title);
    body.append("caption", form.caption);
    body.append("category_id", form.category_id);
    form.tags
      .split(",")
      .map((tag) => tag.trim())
      .filter(Boolean)
      .forEach((tag) => body.append("tags[]", tag));
    files.forEach((file) => body.append("files[]", file));
    removed.forEach((value) => body.append("remove_media[]", value));
    try {
      const result = await request(id ? `${root}/${id}` : root, {
        method: "POST",
        body,
        token: session.token,
      });
      navigate(`/dashboard/content/${result.id}`, {
        state: result.media_cleanup_pending
          ? {
              notice:
                "Your changes were saved. A removed attachment is awaiting cleanup and will be retried.",
            }
          : null,
      });
    } catch (err) {
      setError(err.status === 409 ? "This post has changed since you opened it. Reload the page before trying again; your unsaved changes will be lost." : err.message);
    } finally {
      setBusy(false);
    }
  }
  async function action(name) {
    if (
      name === "delete" &&
      !window.confirm(
        "Move this content to Trash? Owners and administrators can restore it for 30 days.",
      )
    )
      return;
    setBusy(true);
    setError("");
    try {
      const result = await request(
        `${root}/${id}${name === "delete" ? "" : `/${name}`}`,
        { method: name === "delete" ? "DELETE" : "POST", token: session.token },
      );
      if (name === "delete") navigate("/dashboard/content");
      else if (name === "duplicate")
        navigate(`/dashboard/content/${result.id}`);
      else setReload((current) => current + 1);
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }
  async function restoreTrashed(postId) {
    setBusy(true);
    setError("");
    try {
      await request(`${root}/${postId}/trash-restore`, {
        method: "POST",
        token: session.token,
      });
      setReload((current) => current + 1);
    } catch (err) {
      setError(
        err.status === 410
          ? "This post is past the 30-day recovery period."
          : err.message,
      );
    } finally {
      setBusy(false);
    }
  }
  return (
    <div>
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <p className="text-xs font-bold uppercase tracking-widest text-indigo-600">
            Your workspace
          </p>
          <h1 className="mt-2 text-3xl font-semibold">
            Content{" "}
            {editing
              ? id
                ? "editor"
                : "creation"
              : id
                ? "details"
                : "library"}
          </h1>
        </div>
        <Link
          to={editing || id ? "/dashboard/content" : "/dashboard/content/new"}
          className={button}
        >
          {editing || id ? "Back to library" : "Create Post"}
        </Link>
      </div>
      {location.state?.notice && (
        <p
          role="status"
          className="mt-5 rounded-lg bg-amber-50 p-4 text-sm text-amber-800"
        >
          {location.state.notice}
        </p>
      )}
      {error && (
        <p
          role="alert"
          className="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-800"
        >
          {error}
        </p>
      )}
      {editing && id && !post ? (
        !error && (
          <p className="mt-6" role="status">
            Loading content…
          </p>
        )
      ) : editing ? (
        <form onSubmit={save} className="mt-6 grid gap-6 lg:grid-cols-2">
          <section className="space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
            <label className="block text-sm font-semibold">
              Title
              <input
                className={input}
                required
                maxLength={255}
                value={form.title}
                onChange={(e) => setForm({ ...form, title: e.target.value })}
              />
            </label>
            <label className="block text-sm font-semibold">
              Caption
              <textarea
                className={input}
                rows={5}
                value={form.caption}
                onChange={(e) => setForm({ ...form, caption: e.target.value })}
              />
            </label>
            <label className="block text-sm font-semibold">
              Category
              <select
                required
                className={input}
                value={form.category_id}
                onChange={(e) =>
                  setForm({ ...form, category_id: e.target.value })
                }
              >
                <option value="">Select category</option>
                {categories.map((category) => (
                  <option key={category.id} value={category.id}>
                    {category.name}
                  </option>
                ))}
              </select>
            </label>
            <label className="block text-sm font-semibold">
              Tags <span className="font-normal">(comma separated)</span>
              <input
                className={input}
                value={form.tags}
                onChange={(e) => setForm({ ...form, tags: e.target.value })}
              />
            </label>
            <label className="block text-sm font-semibold">
              Attachments
              <input
                type="file"
                multiple
                accept="image/jpeg,image/png,image/webp,video/mp4"
                className={input}
                onChange={(e) => setFiles([...e.target.files])}
              />
            </label>
            <p className="text-xs text-slate-500">
              Up to ten JPEG, PNG or WebP images (10 MB each), or one MP4 video
              (100 MB).
            </p>
            {post?.media.map((asset) => (
              <label key={asset.id} className="flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={removed.includes(asset.id)}
                  onChange={(e) =>
                    setRemoved(
                      e.target.checked
                        ? [...removed, asset.id]
                        : removed.filter((value) => value !== asset.id),
                    )
                  }
                />{" "}
                Remove {asset.mime} attachment
              </label>
            ))}
            <button className={button} disabled={busy || (id && !canEdit)}>
              {busy ? "Saving…" : "Save draft"}
            </button>
          </section>
          <aside className="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 className="font-semibold">Live preview</h2>
            <h3 className="mt-5 text-xl font-semibold break-words">
              {form.title || "Your post title"}
            </h3>
            <p className="mt-3 whitespace-pre-wrap break-words text-sm text-slate-600">
              {form.caption || "Your caption will appear here."}
            </p>
            <div className="mt-5 flex flex-wrap gap-4">
              {post?.media
                .filter((asset) => !removed.includes(asset.id))
                .map((asset) => (
                  <Media
                    key={asset.id}
                    post={post.id}
                    asset={asset}
                    church={church.id}
                    token={session.token}
                  />
                ))}
              {files.map((file, index) => (
                <LocalMedia key={`${file.name}-${index}`} file={file} />
              ))}
            </div>
          </aside>
        </form>
      ) : id ? (
        post ? (
          <div className="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
            <p className="text-xs uppercase text-indigo-600">
              {post.status} · {post.format}
            </p>
            <h2 className="mt-3 text-2xl font-semibold break-words">
              {post.title}
            </h2>
            <p className="mt-3 whitespace-pre-wrap break-words text-slate-600">
              {post.caption}
            </p>
            <p className="mt-4 text-sm text-slate-500">
              {post.category.name} · {post.author.name} ·{" "}
              {new Date(post.created_at).toLocaleDateString()}
            </p>
            <p className="mt-2 text-sm text-slate-500">
              {post.tags.map((tag) => tag.name).join(", ")}
            </p>
            <div className="mt-5 flex flex-wrap gap-4">
              {post.media.map((asset) => (
                <Media
                  key={asset.id}
                  post={post.id}
                  asset={asset}
                  church={church.id}
                  token={session.token}
                />
              ))}
            </div>
            <div className="mt-6 flex flex-wrap gap-2">
              {canEdit && (
                <Link
                  className={secondary}
                  to={`/dashboard/content/${post.id}/edit`}
                >
                  Edit
                </Link>
              )}
              {canDuplicate && (
                <button
                  disabled={busy}
                  className={secondary}
                  onClick={() => action("duplicate")}
                >
                  Duplicate
                </button>
              )}
              {canManage && (
                <>
                  <button
                    disabled={busy}
                    className={secondary}
                    onClick={() =>
                      action(post.status === "archived" ? "restore" : "archive")
                    }
                  >
                    {post.status === "archived" ? "Restore" : "Archive"}
                  </button>
                  <button
                    disabled={busy}
                    className={secondary}
                    onClick={() => action("delete")}
                  >
                    Delete
                  </button>
                </>
              )}
            </div>
          </div>
        ) : (
          !error && (
            <p className="mt-6" role="status">
              Loading content…
            </p>
          )
        )
      ) : (
        <>
          <div
            className="mt-6 flex flex-wrap gap-2"
            aria-label="Content filters"
          >
            {[
              ["all", "All"],
              ["draft", "Drafts"],
              ["published", "Published"],
              ["scheduled", "Scheduled"],
              ["archived", "Archived"],
              ...(canManage ? [["trash", "Trash"]] : []),
            ].map(([value, label]) => (
              <button
                key={value}
                aria-pressed={status === value}
                onClick={() => {
                  setStatus(value);
                  setPage(1);
                }}
                className={status === value ? button : secondary}
              >
                {label}
              </button>
            ))}
          </div>
          <p className="mt-3 text-xs text-slate-500">
            {status === "trash"
              ? "Deleted posts can be restored for 30 days. Expired posts await permanent cleanup."
              : "Publishing and scheduling are not available yet."}
          </p>
          {!items ? (
            !error && (
              <p className="mt-6" role="status">
                Loading content…
              </p>
            )
          ) : items.data.length === 0 ? (
            <p className="mt-6 rounded-xl border border-slate-200 bg-white p-6">
              {status === "trash" ? "Trash is empty." : "No content found."}
            </p>
          ) : status === "trash" ? (
            <div className="mt-6 space-y-3">
              {items.data.map((item) => (
                <div
                  key={item.id}
                  className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5"
                >
                  <div>
                    <h2 className="font-semibold break-words">{item.title}</h2>
                    <p className="mt-2 text-sm text-slate-500">
                      Deleted {new Date(item.deleted_at).toLocaleDateString()} ·{" "}
                      {item.author.name}
                    </p>
                  </div>
                  <button
                    type="button"
                    disabled={
                      busy || !item.recoverable
                    }
                    className={secondary}
                    onClick={() => restoreTrashed(item.id)}
                    aria-label={`Restore ${item.title}`}
                  >
                    Restore
                  </button>
                </div>
              ))}
            </div>
          ) : (
            <div className="mt-6 space-y-3">
              {items.data.map((item) => (
                <Link
                  key={item.id}
                  to={`/dashboard/content/${item.id}`}
                  className="flex flex-wrap gap-4 rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-300"
                >
                  <div className="w-24 shrink-0">
                    {item.media[0] ? (
                      <Media
                        thumbnail
                        post={item.id}
                        asset={item.media[0]}
                        church={church.id}
                        token={session.token}
                      />
                    ) : (
                      <div className="rounded-lg bg-slate-100 p-4 text-xs text-slate-500">
                        No media
                      </div>
                    )}
                  </div>
                  <div className="min-w-0 flex-1">
                    <h2 className="font-semibold break-words">{item.title}</h2>
                    <p className="mt-1 text-sm text-slate-500 break-words">
                      {item.caption}
                    </p>
                    <p className="mt-2 text-xs text-slate-500">
                      {item.category.name} · {item.format} · {item.author.name}{" "}
                      · {new Date(item.created_at).toLocaleDateString()} ·{" "}
                      {item.status}
                    </p>
                  </div>
                </Link>
              ))}
            </div>
          )}
          {items && (
            <div className="mt-5 flex items-center gap-4">
              <button
                disabled={page <= 1}
                className={secondary}
                onClick={() => setPage(page - 1)}
              >
                Previous
              </button>
              <span className="text-sm">
                Page {items.current_page} of {items.last_page}
              </span>
              <button
                disabled={page >= items.last_page}
                className={secondary}
                onClick={() => setPage(page + 1)}
              >
                Next
              </button>
            </div>
          )}
        </>
      )}
    </div>
  );
}
