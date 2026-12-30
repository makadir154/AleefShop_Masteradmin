import { useTranslation } from "react-i18next";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import { formatLedgerDate } from "./ledgerRows";

export const amount = (value) => getAmountWithSign(Number(value) || 0);
export const date = (value) => formatLedgerDate(value) || "—";
export const localized = (value) => {
  if (!value) return "";
  if (typeof value === "string") return value;
  return value.en || Object.values(value).find(Boolean) || "";
};
export const titleCase = (value) => String(value || "").replaceAll("_", " ");

export const Badge = ({ children, tone }) => (
  <span className={`as-badge${tone ? ` is-${tone}` : ""}`}>{children}</span>
);

export const Card = ({ title, extra, children }) => (
  <div className="as-card">
    {title ? (
      <div className="as-card-head">
        <h3>{title}</h3>
        {extra}
      </div>
    ) : null}
    {children}
  </div>
);

export const Empty = ({ children }) => <div className="as-empty">{children}</div>;

export const KV = ({ label, children }) => (
  <div className="as-kv">
    <span>{label}</span>
    <b>{children ?? "—"}</b>
  </div>
);

export const Tiles = ({ items }) => (
  <div className="as-tiles">
    {items.map((item) =>
      item.onClick ? (
        <button key={item.label} type="button" className="as-tile as-tile-btn" onClick={item.onClick}>
          <span>{item.label}</span>
          <b>{item.value}</b>
        </button>
      ) : (
        <div key={item.label} className="as-tile">
          <span>{item.label}</span>
          <b>{item.value}</b>
        </div>
      )
    )}
  </div>
);

export const Timeline = ({ steps }) => (
  <ol className="as-timeline">
    {(steps || []).map((step, index) => (
      <li key={`${step.step || step.from_status || step.id || index}`} className={step.done ? "is-done" : ""}>
        <i aria-hidden="true" />
        <div>
          <b>{titleCase(step.step || step.to_status || step.label || step.from || "")}</b>
          {step.at ? <small>{date(step.at)}</small> : null}
          {step.review_note || step.note ? <p>{step.review_note || step.note}</p> : null}
          {step.message ? <p>{step.message}</p> : null}
        </div>
      </li>
    ))}
  </ol>
);

export const Table = ({ columns, rows, empty }) => {
  const { t } = useTranslation();
  if (!rows?.length) return <Empty>{empty || t("No records yet.")}</Empty>;
  return (
    <div className="as-table-wrap">
      <table className="as-table">
        <thead>
          <tr>
            {columns.map((col) => (
              <th key={col.key}>{col.label}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((row, index) => (
            <tr key={row.id ?? row.key ?? index}>
              {columns.map((col) => (
                <td key={col.key}>{col.render ? col.render(row, index) : row[col.key] ?? "—"}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
};
