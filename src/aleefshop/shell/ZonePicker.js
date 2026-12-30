import { useEffect, useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import useGetZoneList from "api-manage/hooks/react-query/zone-list/zone-list";

// Writes the same localStorage keys the rest of the app reads (zoneid as
// "[id]" JSON array, location as display text) and reloads into /home.
const chooseZone = (zone) => {
  localStorage.setItem("zoneid", `[${zone.id}]`);
  localStorage.setItem("location", zone.display_name || zone.name || "");
  window.location.assign("/home");
};

const ZonePicker = ({ open, onClose }) => {
  const { t } = useTranslation();
  const { data, refetch, isLoading } = useGetZoneList();
  const [query, setQuery] = useState("");

  useEffect(() => {
    if (open) refetch();
  }, [open, refetch]);

  const zones = useMemo(() => (Array.isArray(data) ? data : []), [data]);
  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return zones;
    return zones.filter((zone) =>
      `${zone.display_name || ""} ${zone.name || ""}`
        .toLowerCase()
        .includes(q)
    );
  }, [zones, query]);

  if (!open) return null;

  return (
    <div
      className="as-modal"
      role="dialog"
      aria-modal="true"
      aria-label={t("Choose your delivery zone")}
      onClick={(e) => {
        if (e.target === e.currentTarget) onClose?.();
      }}
    >
      <div className="as-modal-card">
        <div className="as-modal-head">
          <h2>{t("Choose your delivery zone")}</h2>
          <button
            type="button"
            className="as-modal-close"
            onClick={onClose}
            aria-label={t("Close")}
          >
            &times;
          </button>
        </div>
        <input
          className="as-modal-input"
          type="search"
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          placeholder={t("Search zone or country")}
          aria-label={t("Search zone or country")}
        />
        {isLoading && <p className="as-modal-note">{t("Loading zones...")}</p>}
        {!isLoading && filtered.length === 0 && (
          <p className="as-modal-note">
            {t("No delivery zone is available right now.")}
          </p>
        )}
        {!isLoading && filtered.length > 0 && (
          <ul className="as-modal-list">
            {filtered.map((zone) => (
              <li key={zone.id}>
                <button type="button" onClick={() => chooseZone(zone)}>
                  <span>{zone.display_name || zone.name}</span>
                </button>
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
};

export default ZonePicker;
