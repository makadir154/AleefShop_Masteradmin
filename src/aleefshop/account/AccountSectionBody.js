import { useState } from "react";
import { useTranslation } from "react-i18next";
import { isSectionUnavailable, useAccountSection } from "./accountApi";
import { CollaborationBody, KycBody, ProPortfolioBody, RankJourneyBody } from "./AccountSectionBodyMore";
import { KhatabookBody, ReturnsBody, SecurityBody, SupportBody, VendorSubscriptionsBody } from "./AccountSectionBodyMore2";
import {
  Badge,
  Card,
  Empty,
  KV,
  Table,
  Tiles,
  Timeline,
  amount,
  date,
  localized,
  titleCase,
} from "./accountUi";

export const SECTION_META = {
  overview: { title: "Account overview", subtitle: "Your rank, verification and activity at a glance." },
  kyc: { title: "Profile & KYC", subtitle: "Verification status, documents, review history and resubmission." },
  walletLedger: { title: "Wallets & full ledger", subtitle: "Available balance with pending, hold, released and reversed history." },
  rewards: { title: "Rewards & coupons", subtitle: "Loyalty, action, shopping, referral, promo and prize rewards." },
  referrals: { title: "Invitation & referral", subtitle: "Your referral code, invited users and eligible referral status." },
  rankJourney: { title: "Rank journey", subtitle: "Requirements, progress, benefits and application status for every rank." },
  proPortfolio: { title: "Pro portfolio", subtitle: "Pro membership, upgrade history and affiliate eligibility." },
  collaboration: { title: "Collaboration team", subtitle: "Team tree, performance and collaboration access." },
  vendorSubscriptions: { title: "Vendor subscriptions", subtitle: "Vendor-wise plans, expiry, renewal, due and payments." },
  khatabook: { title: "Digital ledger / Khatabook", subtitle: "Vendor-wise credit, due, partial payments and statements." },
  returns: { title: "Returns & refunds", subtitle: "Return requests, refund timeline and refund ledger." },
  support: { title: "Chat & support", subtitle: "Order-linked support cases, ticket history and replies." },
  security: { title: "Settings & security", subtitle: "Login devices, OTP status, privacy and consent controls." },
};

/* ---------- section bodies ---------- */

const OverviewBody = ({ data, onOpenSection, onOpenLedger }) => {
  const { t } = useTranslation();
  const rank = data?.rank || {};
  const current = rank.current_rank;
  const next = rank.next_rank;
  const verification = data?.verification || {};
  const summary = data?.summary || {};
  return (
    <>
      <div className="as-grid-2">
        <Card title={t("Rank")} extra={current ? <Badge>{localized(current.name)}</Badge> : null}>
          {next ? (
            <>
              <p className="as-muted">
                {t("Next rank")}: <b>{localized(next.name)}</b>
              </p>
              <div className="as-progress" aria-label={`${Number(rank.progress_percent || 0)}%`}>
                <span style={{ width: `${Math.min(100, Number(rank.progress_percent || 0))}%` }} />
              </div>
              <small>{Number(rank.progress_percent || 0)}%</small>
            </>
          ) : (
            <p className="as-muted">{t("You are at the highest rank.")}</p>
          )}
          {rank.pending_request ? (
            <p className="as-muted">
              {t("Application")}: <Badge tone="warn">{titleCase(rank.pending_request.status)}</Badge>
            </p>
          ) : null}
          <button type="button" className="as-link-btn" onClick={() => onOpenSection("rankJourney")}>
            {t("Open rank journey")}
          </button>
        </Card>

        <Card
          title={t("Account verification")}
          extra={
            <Badge tone={verification.kyc_verified ? "ok" : "warn"}>
              {titleCase(verification.kyc_status || "not_started")}
            </Badge>
          }
        >
          <KV label={t("Email")}>{verification.email_verified ? t("Verified") : t("Not verified")}</KV>
          <KV label={t("Phone")}>{verification.phone_verified ? t("Verified") : t("Not verified")}</KV>
          <KV label={t("KYC")}>{verification.kyc_verified ? t("Verified") : t("Pending or not submitted")}</KV>
          {verification.kyc_note ? <p className="as-muted">{verification.kyc_note}</p> : null}
          <button type="button" className="as-link-btn" onClick={() => onOpenSection("kyc")}>
            {t("Open profile & KYC")}
          </button>
        </Card>
      </div>

      <Card title={t("Order & reward summary")}>
        <Tiles
          items={[
            { label: t("Total orders"), value: summary.orders_total ?? 0, onClick: () => onOpenLedger("orders") },
            { label: t("Active orders"), value: summary.orders_active ?? 0, onClick: () => onOpenLedger("orders") },
            { label: t("Wallet balance"), value: amount(summary.wallet_balance), onClick: () => onOpenLedger("wallet") },
            { label: t("Loyalty points"), value: summary.loyalty_points ?? 0, onClick: () => onOpenLedger("loyalty") },
            { label: t("Rewards pending"), value: summary.rewards_pending ?? 0, onClick: () => onOpenSection("rewards") },
            { label: t("Rewards released"), value: summary.rewards_released ?? 0, onClick: () => onOpenSection("rewards") },
            { label: t("Referrals"), value: summary.referrals_total ?? 0, onClick: () => onOpenSection("referrals") },
            { label: t("Open returns"), value: summary.returns_open ?? 0, onClick: () => onOpenSection("returns") },
          ]}
        />
        <button type="button" className="as-link-btn" onClick={() => onOpenLedger("orders")}>
          {t("Open ledgers")}
        </button>
      </Card>
    </>
  );
};

const WalletLedgerBody = ({ data, onOpenLedger }) => {
  const { t } = useTranslation();
  const summary = data?.summary || {};
  const statuses = ["pending", "hold", "released", "reversed"];
  const entries = data?.entries || [];
  return (
    <>
      <Tiles
        items={[
          { label: t("Available balance"), value: amount(data?.balance) },
          ...statuses.map((status) => ({
            label: t(titleCase(status)),
            value: `${amount(summary[status]?.amount)} (${summary[status]?.count ?? 0})`,
          })),
        ]}
      />
      <Card title={t("Monetary wallet ledger")}>
        <Table
          columns={[
            { key: "date", label: t("Date"), render: (row) => date(row.created_at) },
            { key: "type", label: t("Details"), render: (row) => titleCase(row.transaction_type) },
            { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.status)}</Badge> },
            {
              key: "amount",
              label: t("Amount"),
              render: (row) => `${row.direction === "debit" ? "-" : "+"} ${amount(row.amount)}`,
            },
            { key: "balance", label: t("Balance"), render: (row) => (row.balance != null ? amount(row.balance) : "—") },
          ]}
          rows={entries}
        />
        {Number(data?.total_size) > entries.length ? (
          <button type="button" className="as-link-btn" onClick={() => onOpenLedger("wallet")}>
            {t("Open full ledger")}
          </button>
        ) : null}
      </Card>
    </>
  );
};

const RewardsBody = ({ data, refetch }) => {
  const { t } = useTranslation();
  const [category, setCategory] = useState("all");
  const categories = data?.categories || [];
  const allEntries = data?.entries?.data || data?.entries || [];
  const entries = category === "all" ? allEntries : allEntries.filter((row) => row.category === category);
  const active = category === "all" ? null : categories.find((c) => c.key === category);
  const labels = {
    loyalty: "Loyalty", action: "Action", shopping: "Shopping",
    referral: "Referral", promo: "Promo", prize: "Prize",
  };
  return (
    <>
      <div className="as-tabs" role="tablist">
        <button type="button" role="tab" aria-selected={category === "all"} className={`as-tab${category === "all" ? " is-active" : ""}`} onClick={() => setCategory("all")}>
          {t("All")}
        </button>
        {categories.map((item) => (
          <button key={item.key} type="button" role="tab" aria-selected={category === item.key} className={`as-tab${category === item.key ? " is-active" : ""}`} onClick={() => setCategory(item.key)}>
            {t(labels[item.key] || titleCase(item.key))} ({item.entries})
          </button>
        ))}
      </div>
      {active ? (
        <Tiles
          items={[
            { label: t("Entries"), value: active.entries },
            { label: t("Points"), value: Number(active.points_total || 0) },
            { label: t("Amount"), value: amount(active.amount_total) },
          ]}
        />
      ) : null}
      <Card
        title={active ? t(labels[active.key] || active.key) : t("Reward ledger")}
        extra={<button type="button" className="as-link-btn" onClick={() => refetch()}>{t("Refresh")}</button>}
      >
        <Table
          columns={[
            { key: "date", label: t("Date"), render: (row) => date(row.created_at || row.released_at) },
            { key: "reward", label: t("Reward"), render: (row) => <>{row.reward_key || "—"} {row.category ? <Badge>{t(labels[row.category] || row.category)}</Badge> : null}</> },
            { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.status)}</Badge> },
            { key: "points", label: t("Points"), render: (row) => Number(row.points || 0) },
            { key: "amount", label: t("Amount"), render: (row) => amount(row.amount) },
          ]}
          rows={entries}
        />
      </Card>
    </>
  );
};

const ReferralsBody = ({ data }) => {
  const { t } = useTranslation();
  const summary = data?.summary || {};
  const invites = data?.invites?.data || data?.invites || [];
  return (
    <>
      <Tiles
        items={[
          { label: t("Total invited"), value: summary.total ?? 0 },
          { label: t("Registered"), value: summary.registered ?? 0 },
          { label: t("Qualified"), value: summary.qualified ?? 0 },
          { label: t("Pending qualification"), value: summary.pending_qualification ?? 0 },
        ]}
      />
      <Card title={t("Your referral code")}>
        <KV label={t("Code")}>{data?.referral_code || "—"}</KV>
        <KV label={t("Invite link")}>
          <code className="as-code">{data?.referral_link || "—"}</code>
        </KV>
        <KV label={t("Eligible")}>
          <Badge tone={data?.eligible_referral ? "ok" : "warn"}>
            {data?.eligible_referral ? t("Eligible") : t("Not eligible")}
          </Badge>
        </KV>
        {data?.eligibility_reason ? <p className="as-muted">{data.eligibility_reason}</p> : null}
      </Card>
      <Card title={t("Invited users")}>
        <Table
          columns={[
            { key: "name", label: t("Name"), render: (row) => row.invitee?.name || "—" },
            { key: "email", label: t("Email"), render: (row) => row.invitee?.email || "—" },
            { key: "phone", label: t("Phone"), render: (row) => row.invitee?.phone || "—" },
            { key: "joined", label: t("Joined"), render: (row) => date(row.invitee?.joined_at) },
            { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.eligible_status || row.status)}</Badge> },
          ]}
          rows={invites}
        />
      </Card>
    </>
  );
};

/* ---------- panel ---------- */

const BODIES = {
  overview: OverviewBody,
  walletLedger: WalletLedgerBody,
  rewards: RewardsBody,
  referrals: ReferralsBody,
  kyc: KycBody,
  rankJourney: RankJourneyBody,
  proPortfolio: ProPortfolioBody,
  collaboration: CollaborationBody,
  vendorSubscriptions: VendorSubscriptionsBody,
  khatabook: KhatabookBody,
  returns: ReturnsBody,
  support: SupportBody,
  security: SecurityBody,
};

const AccountSectionPanel = ({ sectionKey, onOpenSection, onOpenLedger }) => {
  const { t } = useTranslation();
  const meta = SECTION_META[sectionKey] || SECTION_META.overview;
  const query = useAccountSection(sectionKey);
  const Body = BODIES[sectionKey];

  let content;
  if (!Body) {
    content = <Empty>{t("This section is not available yet.")}</Empty>;
  } else if (isSectionUnavailable(query.error)) {
    content = <Empty>{t("This section is not available on this server yet. It will appear once the backend update is deployed.")}</Empty>;
  } else if (query.isLoading) {
    content = (
      <div className="as-skel-wrap" aria-busy="true">
        <span className="as-skel" />
        <span className="as-skel as-ledger-skel" />
      </div>
    );
  } else if (query.error) {
    content = (
      <Empty>
        {t("Could not load this section.")}{" "}
        <button type="button" className="as-link-btn" onClick={() => query.refetch()}>{t("Try again")}</button>
      </Empty>
    );
  } else {
    content = <Body data={query.data || {}} refetch={query.refetch} onOpenSection={onOpenSection} onOpenLedger={onOpenLedger} />;
  }

  return (
    <section className="as-panel" aria-label={t(meta.title)}>
      <header className="as-panel-head">
        <div>
          <h2>{t(meta.title)}</h2>
          <p className="as-muted">{t(meta.subtitle)}</p>
        </div>
        {query.isFetching && !query.isLoading ? <span className="as-muted">{t("Updating…")}</span> : null}
      </header>
      {content}
    </section>
  );
};

export default AccountSectionPanel;
