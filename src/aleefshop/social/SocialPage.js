import { useEffect, useState } from "react";
import { useQuery, useQueryClient } from "react-query";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { getToken } from "helper-functions/getToken";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import { HOOK_EVENTS, runHook } from "../hooks";
import {
  fetchFeed,
  fetchLives,
  createPost,
  setPostLike,
  setPostSave,
  fetchComments,
  addPostComment,
  joinLiveRoom,
} from "../adapters/socialAdapter";

const TABS = ["everyday", "discover", "live", "reels", "stories"];
const TAB_LABEL = {
  everyday: "Your Everyday",
  discover: "Discover",
  live: "Live Shopping",
  reels: "Reels",
  stories: "Stories",
};

const timeAgo = (value, t) => {
  if (!value) return "";
  const date = new Date(String(value).replace(" ", "T"));
  if (Number.isNaN(date.getTime())) return "";
  const mins = Math.floor((Date.now() - date.getTime()) / 60000);
  if (mins < 1) return t("Just now");
  if (mins < 60) return `${mins}m`;
  const hours = Math.floor(mins / 60);
  if (hours < 24) return `${hours}h`;
  return date.toLocaleDateString(undefined, { day: "numeric", month: "short" });
};

const liveStart = (value) => {
  if (!value) return "";
  const date = new Date(String(value).replace(" ", "T"));
  if (Number.isNaN(date.getTime())) return "";
  return date.toLocaleString(undefined, { day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });
};

const SocialPage = ({ initialTab = "discover" }) => {
  const { t } = useTranslation();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [signedIn, setSignedIn] = useState(false);
  const [tab, setTab] = useState(TABS.includes(initialTab) ? initialTab : "discover");
  const [draft, setDraft] = useState("");
  const [posting, setPosting] = useState(false);
  const [busyId, setBusyId] = useState(null);
  const [openComments, setOpenComments] = useState(null);
  const [commentsByPost, setCommentsByPost] = useState({});
  const [commentDraft, setCommentDraft] = useState("");

  useEffect(() => {
    setSignedIn(Boolean(getToken()));
  }, []);

  const feedQuery = useQuery(["aleefshop-social", tab], () => fetchFeed(tab), {
    enabled: signedIn && tab !== "live",
    staleTime: 15000,
    retry: false,
  });
  const liveQuery = useQuery(["aleefshop-live"], fetchLives, {
    enabled: signedIn && tab === "live",
    staleTime: 15000,
    retry: false,
  });

  const openAuth = () => window.dispatchEvent(new CustomEvent("aleefshop:open-auth"));
  const refreshFeed = () => queryClient.invalidateQueries(["aleefshop-social", tab]);
  const refreshLive = () => queryClient.invalidateQueries(["aleefshop-live"]);

  const composerType = tab === "reels" ? "reel" : tab === "stories" ? "story" : "post";

  const submitPost = async () => {
    const body = draft.trim();
    if (!body) return;
    const request = runHook(HOOK_EVENTS.socialBeforePost, { type: composerType, body });
    if (request.cancel) return;
    setPosting(true);
    const result = await createPost({ type: request.type || composerType, body: request.body || body });
    setPosting(false);
    if (!result.ok) {
      toast.error(result.message || t("Could not publish your post."));
      return;
    }
    setDraft("");
    toast.success(t("Posted"));
    refreshFeed();
  };

  const toggleReaction = async (post, kind) => {
    const id = `${kind}-${post.id}`;
    setBusyId(id);
    const result =
      kind === "like" ? await setPostLike(post.id, !post.liked) : await setPostSave(post.id, !post.saved);
    setBusyId(null);
    if (!result.ok) {
      toast.error(result.message || t("Could not update this post."));
      return;
    }
    refreshFeed();
  };

  const toggleComments = async (post) => {
    if (openComments === post.id) {
      setOpenComments(null);
      return;
    }
    setOpenComments(post.id);
    setCommentDraft("");
    if (!commentsByPost[post.id]) {
      const list = await fetchComments(post.id);
      setCommentsByPost((prev) => ({ ...prev, [post.id]: list || [] }));
    }
  };

  const submitComment = async (post) => {
    const body = commentDraft.trim();
    if (!body) return;
    setBusyId(`comment-${post.id}`);
    const result = await addPostComment(post.id, body);
    setBusyId(null);
    if (!result.ok) {
      toast.error(result.message || t("Could not add your comment."));
      return;
    }
    setCommentsByPost((prev) => ({ ...prev, [post.id]: result.comments }));
    setCommentDraft("");
    refreshFeed();
  };

  const openProduct = (product) => {
    if (!product) return;
    router.push({
      pathname: "/product/[id]",
      query: { id: `${product.slug || product.id}`, module_id: `${product.moduleId || ""}` },
    });
  };

  const joinLive = async (room) => {
    const request = runHook(HOOK_EVENTS.liveBeforeJoin, { roomId: room.id });
    if (request.cancel) return;
    setBusyId(`live-${room.id}`);
    const result = await joinLiveRoom(room.id);
    setBusyId(null);
    if (!result.ok) {
      toast.error(result.message || t("Could not join this live."));
      refreshLive();
      return;
    }
    toast.success(t("You joined the live"));
    refreshLive();
  };

  const renderPost = (post) => {
    const initial = (post.author?.name || "A").trim().charAt(0).toUpperCase();
    const comments = commentsByPost[post.id];
    const isOpen = openComments === post.id;
    return (
      <article key={post.id} className="as-sp-card">
        <header className="as-sp-head">
          <span className="as-sp-avatar" aria-hidden="true">
            {post.author?.image ? <img src={post.author.image} alt="" /> : initial}
          </span>
          <div className="as-sp-who">
            <strong>{post.author?.name || t("Customer")}</strong>
            <small>
              {timeAgo(post.createdAt, t)}
              {post.type !== "post" ? ` · ${t(post.type === "reel" ? "Reel" : "Story")}` : ""}
            </small>
          </div>
        </header>

        {post.body ? <p className="as-sp-body">{post.body}</p> : null}
        {post.mediaUrl ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img className="as-sp-media" src={post.mediaUrl} alt={post.body || t("Post media")} loading="lazy" />
        ) : null}

        {post.product ? (
          <button type="button" className="as-sp-product" onClick={() => openProduct(post.product)}>
            {post.product.image ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={post.product.image} alt="" loading="lazy" />
            ) : (
              <span className="as-sp-product-glyph" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">
                  <path d="M6 8h12l-1 12H7L6 8zM9 8a3 3 0 016 0" />
                </svg>
              </span>
            )}
            <span className="as-sp-product-info">
              <strong>{post.product.name}</strong>
              <small>{getAmountWithSign(post.product.price)}</small>
            </span>
            <span className="as-sp-product-go">{t("View")}</span>
          </button>
        ) : null}

        <div className="as-sp-actions">
          <button
            type="button"
            className={`as-btn as-sp-action${post.liked ? " is-on" : ""}`}
            aria-pressed={post.liked}
            disabled={busyId === `like-${post.id}`}
            onClick={() => toggleReaction(post, "like")}
          >
            {post.liked ? t("Liked") : t("Like")} · {post.likesCount}
          </button>
          <button
            type="button"
            className="as-btn as-sp-action"
            aria-expanded={isOpen}
            onClick={() => toggleComments(post)}
          >
            {t("Comments")} · {post.commentsCount}
          </button>
          <button
            type="button"
            className={`as-btn as-sp-action${post.saved ? " is-on" : ""}`}
            aria-pressed={post.saved}
            disabled={busyId === `save-${post.id}`}
            onClick={() => toggleReaction(post, "save")}
          >
            {post.saved ? t("Saved") : t("Save")} · {post.savesCount}
          </button>
        </div>

        {isOpen ? (
          <div className="as-sp-comments">
            {comments === undefined ? (
              <p className="as-sp-muted">{t("Loading comments…")}</p>
            ) : comments.length === 0 ? (
              <p className="as-sp-muted">{t("No comments yet. Be the first.")}</p>
            ) : (
              <ul>
                {comments.map((c) => (
                  <li key={c.id}>
                    <strong>{c.author?.name || t("Customer")}</strong> {c.body}
                  </li>
                ))}
              </ul>
            )}
            <div className="as-sp-comment-form">
              <input
                type="text"
                value={commentDraft}
                maxLength={500}
                placeholder={t("Write a comment…")}
                aria-label={t("Write a comment")}
                onChange={(e) => setCommentDraft(e.target.value)}
                onKeyDown={(e) => {
                  if (e.key === "Enter") submitComment(post);
                }}
              />
              <button
                type="button"
                className="as-btn as-btn-primary"
                disabled={!commentDraft.trim() || busyId === `comment-${post.id}`}
                onClick={() => submitComment(post)}
              >
                {t("Send")}
              </button>
            </div>
          </div>
        ) : null}
      </article>
    );
  };

  const renderLive = () => {
    if (liveQuery.isLoading) {
      return (
        <div className="as-sp-list">
          <span className="as-skel as-sp-skel" />
          <span className="as-skel as-sp-skel" />
        </div>
      );
    }
    if (liveQuery.isError) {
      return (
        <div className="as-empty">
          <p>{t("Could not load live shows. Please try again.")}</p>
          <button type="button" className="as-btn as-btn-primary" onClick={() => liveQuery.refetch()}>
            {t("Retry")}
          </button>
        </div>
      );
    }
    if (!liveQuery.data?.available) {
      return (
        <div className="as-empty">
          <p>{t("Live Shopping is not available on this server yet.")}</p>
        </div>
      );
    }
    const rooms = liveQuery.data.rooms || [];
    if (rooms.length === 0) {
      return (
        <div className="as-empty">
          <p>{t("No live shows are scheduled right now.")}</p>
        </div>
      );
    }
    return (
      <div className="as-sp-list">
        {rooms.map((room) => (
          <article key={room.id} className="as-sp-card as-live-card">
            <div className="as-sp-live-head">
              <div className="as-sp-who">
                <strong>{room.title}</strong>
                <small>
                  {room.host?.name ? `${room.host.name} · ` : ""}
                  {room.status === "live"
                    ? `${room.viewerCount} ${t("watching")}`
                    : `${t("Starts")} ${liveStart(room.startsAt) || "—"}`}
                </small>
              </div>
              <span className={`as-pill as-live-status as-live-status-${room.status}`}>
                {room.status === "live" ? t("LIVE") : t("Upcoming")}
              </span>
            </div>
            {room.description ? <p className="as-sp-body">{room.description}</p> : null}
            {room.product ? (
              <button type="button" className="as-sp-product" onClick={() => openProduct(room.product)}>
                {room.product.image ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={room.product.image} alt="" loading="lazy" />
                ) : (
                  <span className="as-sp-product-glyph" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false">
                      <path d="M6 8h12l-1 12H7L6 8zM9 8a3 3 0 016 0" />
                    </svg>
                  </span>
                )}
                <span className="as-sp-product-info">
                  <strong>{room.product.name}</strong>
                  <small>{getAmountWithSign(room.product.price)}</small>
                </span>
                <span className="as-sp-product-go">{t("View")}</span>
              </button>
            ) : null}
            {room.status === "live" ? (
              <div className="as-sp-actions">
                <button
                  type="button"
                  className="as-btn as-btn-primary as-sp-action"
                  disabled={busyId === `live-${room.id}`}
                  onClick={() => joinLive(room)}
                >
                  {t("Join live")}
                </button>
              </div>
            ) : null}
          </article>
        ))}
      </div>
    );
  };

  const renderFeed = () => {
    if (feedQuery.isLoading) {
      return (
        <div className="as-sp-list">
          <span className="as-skel as-sp-skel" />
          <span className="as-skel as-sp-skel" />
        </div>
      );
    }
    if (feedQuery.isError) {
      return (
        <div className="as-empty">
          <p>{t("Could not load the feed. Please try again.")}</p>
          <button type="button" className="as-btn as-btn-primary" onClick={() => feedQuery.refetch()}>
            {t("Retry")}
          </button>
        </div>
      );
    }
    if (!feedQuery.data?.available) {
      return (
        <div className="as-empty">
          <p>{t("Social feed is not available on this server yet.")}</p>
        </div>
      );
    }
    const posts = feedQuery.data.posts || [];
    return (
      <div className="as-sp-list">
        <div className="as-sp-composer">
          <textarea
            value={draft}
            maxLength={2000}
            rows={2}
            placeholder={
              composerType === "reel"
                ? t("Describe your reel…")
                : composerType === "story"
                ? t("Write a story…")
                : t("Share something with shoppers…")
            }
            aria-label={t("Create a post")}
            onChange={(e) => setDraft(e.target.value)}
          />
          <button
            type="button"
            className="as-btn as-btn-primary"
            disabled={!draft.trim() || posting}
            onClick={submitPost}
          >
            {posting ? t("Posting…") : t("Post")}
          </button>
        </div>
        {posts.length === 0 ? (
          <div className="as-empty">
            <p>{t("Nothing here yet. Be the first to post.")}</p>
          </div>
        ) : (
          posts.map(renderPost)
        )}
      </div>
    );
  };

  return (
    <div className="aleef">
      <div className="as-wrap as-sp">
        <header className="as-sp-top">
          <h1>{t("AleefShop Social")}</h1>
          <p>{t("Discover, watch and shop from shoppers and sellers.")}</p>
        </header>

        <div className="as-sp-tabs" role="tablist" aria-label={t("Social sections")}>
          {TABS.map((key) => (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={tab === key}
              className={tab === key ? "is-active" : ""}
              onClick={() => {
                setTab(key);
                setOpenComments(null);
              }}
            >
              {t(TAB_LABEL[key])}
            </button>
          ))}
        </div>

        {!signedIn ? (
          <div className="as-empty">
            <p>{t("Sign in to see the feed and live shows.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={openAuth}>
              {t("Sign in")}
            </button>
          </div>
        ) : tab === "live" ? (
          renderLive()
        ) : (
          renderFeed()
        )}
      </div>
    </div>
  );
};

export default SocialPage;
