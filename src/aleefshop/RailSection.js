import { useCallback, useEffect, useRef, useState } from "react";
import { useTranslation } from "react-i18next";

const RailSection = ({
  eyebrow,
  title,
  subtitle,
  action,
  children,
  ariaLabel,
  testId,
}) => {
  const { t } = useTranslation();
  const railRef = useRef(null);
  const [canScroll, setCanScroll] = useState(false);

  const updateScrollable = useCallback(() => {
    const el = railRef.current;
    if (!el) return;
    setCanScroll(el.scrollWidth - el.clientWidth > 8);
  }, []);

  useEffect(() => {
    updateScrollable();
  });

  useEffect(() => {
    const el = railRef.current;
    if (!el || typeof ResizeObserver === "undefined") return undefined;
    const observer = new ResizeObserver(updateScrollable);
    observer.observe(el);
    return () => observer.disconnect();
  }, [updateScrollable]);

  const scrollByPage = (direction) => {
    const el = railRef.current;
    if (!el) return;
    el.scrollBy({
      left: direction * Math.max(el.clientWidth * 0.85, 240),
      behavior: "smooth",
    });
  };

  return (
    <section className="as-section" data-testid={testId}>
      <div className="as-head">
        <div className="as-head-copy">
          {eyebrow ? <span className="as-eyebrow">{eyebrow}</span> : null}
          <h2 className="as-h2">{title}</h2>
          {subtitle ? <p className="as-sub">{subtitle}</p> : null}
        </div>
        <div className="as-head-actions">
          {action}
          {canScroll ? (
            <>
              <button
                type="button"
                className="as-arrow"
                aria-label={t("Scroll left")}
                onClick={() => scrollByPage(-1)}
              >
                &#8249;
              </button>
              <button
                type="button"
                className="as-arrow"
                aria-label={t("Scroll right")}
                onClick={() => scrollByPage(1)}
              >
                &#8250;
              </button>
            </>
          ) : null}
        </div>
      </div>
      <div
        className="as-rail"
        ref={railRef}
        role="group"
        aria-label={ariaLabel || title}
        onScroll={updateScrollable}
      >
        {children}
      </div>
    </section>
  );
};

export default RailSection;
