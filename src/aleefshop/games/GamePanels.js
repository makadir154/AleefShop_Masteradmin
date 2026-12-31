import { useEffect, useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { HOOK_EVENTS, runHook } from "../hooks";
import { newPlayToken, playGame } from "../adapters/gamesAdapter";

const SEGMENT_COLORS = ["#0b6b4f", "#f4c430", "#1d4ed8", "#e4572e", "#6d28d9", "#0e7490"];

const SpinWheel = ({ prizes, rotation, spinning }) => {
  const count = Math.max(prizes.length, 1);
  const seg = 360 / count;
  const stops = prizes
    .map((p, i) => `${SEGMENT_COLORS[i % SEGMENT_COLORS.length]} ${i * seg}deg ${(i + 1) * seg}deg`)
    .join(", ");

  return (
    <div className="as-wheel-wrap">
      <span className="as-wheel-pointer" aria-hidden="true" />
      <div
        className="as-wheel"
        role="img"
        aria-label={prizes.map((p) => p.label).join(", ")}
        style={{
          background: `conic-gradient(${stops || "#ddd 0deg 360deg"})`,
          transform: `rotate(${rotation}deg)`,
          transition: spinning ? "transform 3s cubic-bezier(0.17, 0.67, 0.16, 1)" : "none",
        }}
      >
        {prizes.map((prize, i) => (
          <span
            key={prize.key || i}
            className="as-wheel-label"
            style={{ transform: `rotate(${i * seg + seg / 2}deg)` }}
          >
            <span>{prize.label}</span>
          </span>
        ))}
      </div>
    </div>
  );
};

const ScratchCard = ({ open, text, hint }) => (
  <div className={`as-scratch${open ? " is-open" : ""}`}>
    <div className="as-scratch-prize">
      {open ? <strong>{text}</strong> : <span aria-hidden="true">?</span>}
    </div>
    <div className="as-scratch-cover" aria-hidden="true">
      <span>{hint}</span>
    </div>
  </div>
);

const LuckyTicket = ({ open, text, kicker, idleText }) => (
  <div className={`as-lucky-ticket${open ? " is-open" : ""}`}>
    <span className="as-lucky-kicker">{kicker}</span>
    <strong>{open ? text : idleText}</strong>
  </div>
);

const GamePanel = ({ game, onBack, onPlayed }) => {
  const { t } = useTranslation();
  const [phase, setPhase] = useState("idle"); // idle | busy | spinning | revealing | done
  const [result, setResult] = useState(null);
  const [rotation, setRotation] = useState(0);
  const rotationRef = useRef(0);
  const timers = useRef([]);

  useEffect(() => {
    setPhase("idle");
    setResult(null);
    setRotation(0);
    rotationRef.current = 0;
  }, [game.key]);

  useEffect(
    () => () => {
      timers.current.forEach((id) => clearTimeout(id));
      timers.current = [];
    },
    []
  );

  const prizes = result?.prizes?.length ? result.prizes : game.prizes;
  const remaining = result ? result.remainingToday : game.remainingToday;
  const canPlay = result ? result.canPlay : game.canPlay;
  const finished = phase === "done";
  const busy = phase === "busy" || phase === "spinning" || phase === "revealing";

  const play = async () => {
    if (busy || !canPlay) return;
    const request = runHook(HOOK_EVENTS.gameBeforePlay, { game: game.key, clientToken: newPlayToken() });
    if (request.cancel) return;
    setPhase("busy");
    const response = await playGame(game.key, request.clientToken);
    if (!response.ok) {
      setPhase("idle");
      toast.error(t(response.message));
      if (response.limit) onPlayed?.();
      return;
    }
    setResult(response.result);
    onPlayed?.(response.result);

    if (game.key === "spin") {
      const count = Math.max(response.result.prizes.length, 1);
      const seg = 360 / count;
      const index = response.result.prize.index ?? 0;
      const center = index * seg + seg / 2;
      const current = rotationRef.current;
      const target = current + 360 * 5 + ((360 - center - (current % 360) + 360) % 360);
      rotationRef.current = target;
      setPhase("spinning");
      setRotation(target);
      timers.current.push(setTimeout(() => setPhase("done"), 3100));
    } else if (game.key === "scratch") {
      setPhase("revealing");
      timers.current.push(setTimeout(() => setPhase("done"), 800));
    } else {
      setPhase("revealing");
      timers.current.push(setTimeout(() => setPhase("done"), 900));
    }
  };

  const prizeText = result ? result.prize.label || t("No win") : "";
  const buttonLabel = finished
    ? canPlay
      ? t("Play again")
      : t("Come back tomorrow")
    : busy
    ? t("Please wait...")
    : t(game.key === "spin" ? "Spin now" : game.key === "scratch" ? "Scratch now" : "Draw now");

  return (
    <section className="as-game-panel" aria-label={game.name}>
      <button type="button" className="as-btn as-btn-light as-game-back" onClick={onBack}>
        {t("Back to games")}
      </button>

      <header className="as-game-panel-head">
        <h2>{game.name}</h2>
        <p>{game.description}</p>
      </header>

      <div className="as-game-stage">
        {game.key === "spin" ? (
          <SpinWheel prizes={prizes} rotation={rotation} spinning={phase === "spinning"} />
        ) : game.key === "scratch" ? (
          <ScratchCard
            open={phase === "revealing" || finished}
            text={prizeText}
            hint={t("Tap Scratch now to reveal")}
          />
        ) : (
          <LuckyTicket
            open={phase === "revealing" || finished}
            kicker={t("AleefShop Lucky Draw")}
            idleText={t("Free daily entry")}
            text={prizeText}
          />
        )}
      </div>

      <div className="as-game-result" role="status" aria-live="polite">
        {finished && result ? (
          result.won ? (
            <>
              <strong>
                {t("You won")} {result.prize.label}
              </strong>
              <span>{t("Points are recorded in your Rewards ledger.")}</span>
            </>
          ) : (
            <>
              <strong>{result.prize.label || t("No win this time")}</strong>
              <span>{t("Better luck tomorrow.")}</span>
            </>
          )
        ) : null}
      </div>

      <div className="as-game-actions">
        <button
          type="button"
          className="as-btn as-btn-primary"
          onClick={play}
          disabled={busy || !canPlay}
        >
          {buttonLabel}
        </button>
        <span className="as-game-left">
          {t("Free plays left today")}: {remaining}
        </span>
      </div>

      {game.recentWins.length > 0 ? (
        <div className="as-game-wins">
          <h3>{t("Recent wins")}</h3>
          <ul>
            {game.recentWins.map((win, i) => (
              <li key={`${win.label}-${i}`}>{win.label}</li>
            ))}
          </ul>
        </div>
      ) : null}
    </section>
  );
};

export default GamePanel;
