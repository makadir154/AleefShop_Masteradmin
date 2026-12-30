import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";

const FULL_LEDGER_PAGE = {
  orders: "my-orders",
  wallet: "wallet",
  loyalty: "loyalty-points",
  coupons: "coupons",
};

const SkeletonRows = () => (
  <>
    {[...Array(4)].map((_, index) => (
      <span key={index} className="as-skel as-ledger-skel" />
    ))}
  </>
);

const AccountLedger = ({ tab, rows, isLoading, isError, onRetry, totalSize }) => {
  const { t } = useTranslation();
  const router = useRouter();

  const openRow = (row) => {
    if (row.href) router.push(row.href);
  };

  return (
    <div
      className="as-ledger"
      role="tabpanel"
      id={`as-ledger-panel-${tab}`}
      aria-labelledby={`as-ledger-tab-${tab}`}
    >
      {isLoading ? (
        <SkeletonRows />
      ) : isError ? (
        <div className="as-empty">
          <p>{t("Could not load this ledger right now.")}</p>
          <button type="button" className="as-btn as-btn-primary" onClick={onRetry}>
            {t("Try again")}
          </button>
        </div>
      ) : rows.length === 0 ? (
        <div className="as-empty">{t("No records yet.")}</div>
      ) : (
        <>
          <div className="as-ledger-table" role="table">
            <div className="as-ledger-row as-ledger-head" role="row">
              <span role="columnheader">{t("Date")}</span>
              <span role="columnheader">{t("Details")}</span>
              <span role="columnheader">{t("Amount")}</span>
              <span role="columnheader">{t("Balance")}</span>
            </div>
            {rows.map((row) => (
              <div
                key={row.key}
                className={`as-ledger-row${row.href ? " as-ledger-link" : ""}`}
                role="row"
                onClick={() => openRow(row)}
                onKeyDown={(event) => {
                  if (row.href && (event.key === "Enter" || event.key === " ")) {
                    event.preventDefault();
                    openRow(row);
                  }
                }}
                tabIndex={row.href ? 0 : undefined}
              >
                <span role="cell" className="as-ledger-date">{row.date}</span>
                <span role="cell" className="as-ledger-label">
                  {row.label}
                  {row.status ? <span className="as-badge">{row.status}</span> : null}
                </span>
                <span role="cell" className={`as-ledger-amount is-${row.direction}`}>
                  {row.amount}
                </span>
                <span role="cell" className="as-ledger-balance">{row.balance}</span>
              </div>
            ))}
          </div>
          {Number(totalSize) > rows.length ? (
            <p className="as-ledger-more">
              {t("Showing the latest")} {rows.length} {t("of")} {totalSize}.{" "}
              <button
                type="button"
                className="as-link-btn"
                onClick={() =>
                  router.push(`/profile?page=${FULL_LEDGER_PAGE[tab] || tab}`)
                }
              >
                {t("Open full ledger")}
              </button>
            </p>
          ) : null}
        </>
      )}
    </div>
  );
};

export default AccountLedger;
