import { useEffect, useState } from "react";
import { useQuery, useQueryClient } from "react-query";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import { getToken } from "helper-functions/getToken";
import { fetchGames } from "../adapters/gamesAdapter";
import GamePanel from "./GamePanels";

const GameGlyph = ({ gameKey }) => {
  if (gameKey === "spin") {
    return (
      <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="9" />
        <path d="M12 3v9l6 4M12 12L6 16M12 12l7-1" />
      </svg>
    );
  }
  if (gameKey === "scratch") {
    return (
      <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <rect x="3" y="5" width="18" height="14" rx="2" />
        <path d="M7 15l4-4 3 3 3-3" strokeDasharray="2 2" />
      </svg>
    );
  }
  return (
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
      <path d="M3 8a2 2 0 002 2v4a2 2 0 00-2 2v1h18v-1a2 2 0 01-2-2v-4a2 2 0 012-2V7H3z" />
      <path d="M10 7v10" strokeDasharray="2 2" />
    </svg>
  );
};

const ExploreWinPage = () => {
  const { t } = useTranslation();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [signedIn, setSignedIn] = useState(false);

  useEffect(() => {
    setSignedIn(Boolean(getToken()));
  }, []);

  const query = useQuery(["aleefshop-games"], fetchGames, {
    enabled: signedIn,
    staleTime: 15000,
    retry: false,
  });

  const data = query.data;
  const games = data?.games || [];
  const activeKey = typeof router.query.game === "string" ? router.query.game : "";
  const activeGame = games.find((game) => game.key === activeKey) || null;

  const openGame = (key) => {
    router.replace({ pathname: router.pathname, query: { ...router.query, game: key } }, undefined, {
      shallow: true,
    });
  };
  const closeGame = () => {
    const next = { ...router.query };
    delete next.game;
    router.replace({ pathname: router.pathname, query: next }, undefined, { shallow: true });
  };
  const openAuth = () => window.dispatchEvent(new CustomEvent("aleefshop:open-auth"));

  const refresh = () => queryClient.invalidateQueries(["aleefshop-games"]);

  return (
    <div className="aleef">
      <div className="as-wrap as-games">
        <header className="as-games-head">
          <h1>{t("Explore & Win")}</h1>
          <p>{t("Play a free daily game and earn AleefShop reward points.")}</p>
        </header>

        {!signedIn ? (
          <div className="as-empty">
            <p>{t("Sign in to play Spin & Win, Scratch Card and Lucky Draw.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={openAuth}>
              {t("Sign in")}
            </button>
          </div>
        ) : query.isLoading ? (
          <div className="as-games-grid">
            {[0, 1, 2].map((n) => (
              <span key={n} className="as-skel as-game-skel" />
            ))}
          </div>
        ) : query.isError || data?.failed ? (
          <div className="as-empty">
            <p>{t("Could not load the games. Please try again.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={() => query.refetch()}>
              {t("Retry")}
            </button>
          </div>
        ) : !data?.available ? (
          <div className="as-empty">
            <p>{t("Explore & Win is not available on this server yet.")}</p>
          </div>
        ) : games.length === 0 ? (
          <div className="as-empty">
            <p>{t("No games are live right now.")}</p>
          </div>
        ) : activeGame ? (
          <GamePanel game={activeGame} onBack={closeGame} onPlayed={() => refresh()} />
        ) : (
          <div className="as-games-grid">
            {games.map((game) => (
              <article key={game.key} className="as-game-card">
                <span className="as-game-glyph">
                  <GameGlyph gameKey={game.key} />
                </span>
                <h2>{game.name}</h2>
                <p>{game.description}</p>
                <p className="as-game-status">
                  {game.canPlay
                    ? `${t("Free plays left today")}: ${game.remainingToday}`
                    : t("Come back tomorrow")}
                </p>
                <button
                  type="button"
                  className="as-btn as-btn-primary"
                  onClick={() => openGame(game.key)}
                >
                  {game.canPlay ? t("Play now") : t("View prizes")}
                </button>
              </article>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default ExploreWinPage;
