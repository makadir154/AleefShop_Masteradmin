import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  accountRevokeDevice,
  accountUpdateConsents,
  useAccountMutation,
  useKhatabookStatement,
} from "./accountApi";
import { Badge, Card, Empty, KV, Table, Tiles, Timeline, amount, date, titleCase } from "./accountUi";

/* ---------- Vendor subscriptions ---------- */

export const VendorSubscriptionsBody = ({ data }) => {
  const { t } = useTranslation();
  if (data?.available === false) return <Empty>{t("Vendor subscriptions are not available yet.")}</Empty>;
  const summary = data?.summary || {};
  const subscriptions = data?.subscriptions || [];
  return (
    <>
      <Tiles
        items={[
          { label: t("Total"), value: summary.total ?? 0 },
          { label: t("Active"), value: summary.active ?? 0 },
          { label: t("Due"), value: summary.due ?? 0 },
          { label: t("Expired"), value: summary.expired ?? 0 },
          { label: t("Due amount"), value: amount(summary.due_amount) },
          { label: t("Total paid"), value: amount(summary.total_paid) },
        ]}
      />
      {subscriptions.length === 0 ? <Empty>{t("No vendor subscriptions yet.")}</Empty> : null}
      {subscriptions.map((sub) => (
        <Card
          key={sub.id}
          title={sub.store?.name || `Store #${sub.store?.id}`}
          extra={<Badge tone={sub.status === "active" ? "ok" : sub.is_due ? "warn" : undefined}>{titleCase(sub.status)}</Badge>}
        >
          <KV label={t("Plan")}>{sub.plan_name || "—"}</KV>
          <KV label={t("Amount")}>{amount(sub.amount)}</KV>
          <KV label={t("Billing cycle")}>{titleCase(sub.billing_cycle || "—")}</KV>
          <KV label={t("Starts at")}>{date(sub.starts_at)}</KV>
          <KV label={t("Expires at")}>{date(sub.expires_at)} {sub.days_left != null ? `(${sub.days_left} ${t("days left")})` : ""}</KV>
          <KV label={t("Next due")}>{date(sub.next_due_at)}</KV>
          <KV label={t("Due amount")}>{amount(sub.due_amount)}</KV>
          <h4 className="as-subhead">{t("Payment history")}</h4>
          <Table
            columns={[
              { key: "date", label: t("Paid at"), render: (row) => date(row.paid_at) },
              { key: "amount", label: t("Amount"), render: (row) => amount(row.amount) },
              { key: "method", label: t("Method"), render: (row) => titleCase(row.payment_method || "—") },
              { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.status)}</Badge> },
              { key: "reference", label: t("Reference"), render: (row) => row.reference || "—" },
            ]}
            rows={sub.payments || []}
          />
        </Card>
      ))}
    </>
  );
};

/* ---------- Digital ledger / Khatabook ---------- */

const KhatabookStatement = ({ accountId, onBack }) => {
  const { t } = useTranslation();
  const { data, isLoading, isError, refetch } = useKhatabookStatement(accountId);
  const account = data?.account;
  return (
    <>
      <button type="button" className="as-link-btn" onClick={onBack}>{t("← Back to accounts")}</button>
      {isLoading ? <span className="as-skel as-ledger-skel" /> : null}
      {isError ? <Empty>{t("Could not load this statement.")}</Empty> : null}
      {data ? (
        <>
          <Card title={account?.store?.name || t("Statement")}>
            <Tiles
              items={[
                { label: t("Credit limit"), value: amount(account?.credit_limit) },
                { label: t("Closing balance"), value: amount(data.closing_balance) },
                { label: t("Opening balance"), value: amount(data.opening_balance) },
                { label: t("Total credit"), value: amount(data.total_credit) },
                { label: t("Total paid"), value: amount(data.total_paid) },
                { label: t("Available credit"), value: amount(account?.available_credit) },
              ]}
            />
            <Table
              columns={[
                { key: "date", label: t("Date"), render: (row) => date(row.entry_date || row.created_at) },
                { key: "type", label: t("Type"), render: (row) => titleCase(row.entry_type) },
                { key: "amount", label: t("Amount"), render: (row) => amount(row.amount) },
                { key: "balance", label: t("Balance after"), render: (row) => amount(row.balance_after) },
                { key: "method", label: t("Payment method"), render: (row) => titleCase(row.payment_method || "—") },
                { key: "reference", label: t("Reference"), render: (row) => row.reference || "—" },
              ]}
              rows={data.entries || []}
            />
            {Number(data.total_size) > (data.entries?.length || 0) ? (
              <button type="button" className="as-link-btn" onClick={() => refetch()}>{t("Refresh")}</button>
            ) : null}
          </Card>
        </>
      ) : null}
    </>
  );
};

export const KhatabookBody = ({ data }) => {
  const { t } = useTranslation();
  const [accountId, setAccountId] = useState(null);
  if (accountId) return <KhatabookStatement accountId={accountId} onBack={() => setAccountId(null)} />;
  if (data?.available === false) return <Empty>{t("Khatabook is not available yet.")}</Empty>;
  const summary = data?.summary || {};
  const accounts = data?.accounts || [];
  return (
    <>
      <Tiles
        items={[
          { label: t("Vendor accounts"), value: summary.accounts ?? 0 },
          { label: t("Total due"), value: amount(summary.total_due) },
          { label: t("Total credit limit"), value: amount(summary.total_credit_limit) },
          { label: t("Total available"), value: amount(summary.total_available) },
        ]}
      />
      {accounts.length === 0 ? <Empty>{t("No vendor credit accounts yet.")}</Empty> : null}
      <Table
        columns={[
          { key: "store", label: t("Vendor"), render: (row) => row.store?.name || `#${row.store?.id}` },
          { key: "limit", label: t("Credit limit"), render: (row) => amount(row.credit_limit) },
          { key: "balance", label: t("Due"), render: (row) => amount(row.balance) },
          { key: "available", label: t("Available"), render: (row) => amount(row.available_credit) },
          { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.status)}</Badge> },
          {
            key: "action",
            label: t("Statement"),
            render: (row) => (
              <button type="button" className="as-link-btn" onClick={() => setAccountId(row.id)}>
                {t("View statement")}
              </button>
            ),
          },
        ]}
        rows={accounts}
        empty={t("No vendor credit accounts yet.")}
      />
    </>
  );
};

/* ---------- Returns & refunds ---------- */

export const ReturnsBody = ({ data }) => {
  const { t } = useTranslation();
  if (data?.available === false) return <Empty>{t("Returns & refunds are not available yet.")}</Empty>;
  const summary = data?.summary || {};
  const returns = data?.returns || [];
  return (
    <>
      <Tiles
        items={[
          { label: t("Total"), value: summary.total ?? 0 },
          { label: t("Pending"), value: summary.pending ?? 0 },
          { label: t("Approved"), value: summary.approved ?? 0 },
          { label: t("Refunded"), value: summary.refunded ?? 0 },
          { label: t("Rejected"), value: summary.rejected ?? 0 },
          { label: t("Amount refunded"), value: amount(summary.amount_refunded) },
        ]}
      />
      {returns.length === 0 ? <Empty>{t("No return or refund requests yet.")}</Empty> : null}
      {returns.map((item) => (
        <Card
          key={item.id}
          title={`#${item.order_id} · ${titleCase(item.status)}`}
          extra={<Badge tone={item.status === "refunded" ? "ok" : item.status === "rejected" ? "bad" : "warn"}>{titleCase(item.status)}</Badge>}
        >
          <KV label={t("Refund amount")}>{amount(item.refund_amount)}</KV>
          <KV label={t("Refund method")}>{titleCase(item.refund_method || "—")}</KV>
          <KV label={t("Reason")}>{item.customer_reason || "—"}</KV>
          <KV label={t("Note")}>{item.customer_note || "—"}</KV>
          {item.admin_note ? <KV label={t("Admin note")}>{item.admin_note}</KV> : null}
          <Timeline steps={item.timeline} />
        </Card>
      ))}
    </>
  );
};

/* ---------- Chat & support ---------- */

export const SupportBody = ({ data }) => {
  const { t } = useTranslation();
  const summary = data?.summary || {};
  const cases = data?.cases || [];
  return (
    <>
      <Tiles
        items={[
          { label: t("Total cases"), value: summary.total ?? 0 },
          { label: t("Open"), value: summary.open ?? 0 },
          { label: t("Answered"), value: summary.answered ?? 0 },
          { label: t("Unread"), value: summary.unread ?? 0 },
        ]}
      />
      {cases.length === 0 ? <Empty>{t("No support conversations yet.")}</Empty> : null}
      {cases.map((item) => (
        <Card
          key={item.id}
          title={item.subject || t("Conversation")}
          extra={<Badge tone={item.status === "open" ? "warn" : "ok"}>{titleCase(item.status)}</Badge>}
        >
          <KV label={t("With")}>{item.counterpart?.name || titleCase(item.counterpart?.type || "support")}</KV>
          {item.order_id ? <KV label={t("Order")}>#{item.order_id}</KV> : null}
          <KV label={t("Last message")}>{date(item.last_message_at)}</KV>
          <Timeline
            steps={(item.timeline || []).map((message) => ({
              step: message.from === "customer" ? t("You") : t("Support"),
              at: message.at,
              message: message.message,
            }))}
          />
        </Card>
      ))}
    </>
  );
};

/* ---------- Settings & security ---------- */

export const SecurityBody = ({ data, refetch }) => {
  const { t } = useTranslation();
  const [actionError, setActionError] = useState("");
  const saveConsents = useAccountMutation((consents) => accountUpdateConsents(consents));
  const revoke = useAccountMutation((deviceId) => accountRevokeDevice(deviceId));
  if (data?.available === false) return <Empty>{t("Security settings are not available yet.")}</Empty>;
  const devices = data?.devices || [];
  const otp = data?.otp || {};
  const consents = data?.consents || {};
  const labels = data?.consent_labels || {};

  const toggleConsent = async (key) => {
    setActionError("");
    try {
      await saveConsents.mutateAsync({ [key]: !consents[key] });
      refetch();
    } catch (error) {
      setActionError(error?.response?.data?.message || t("Could not update consent."));
    }
  };

  const onRevoke = async (deviceId) => {
    setActionError("");
    try {
      await revoke.mutateAsync(deviceId);
      refetch();
    } catch (error) {
      setActionError(error?.response?.data?.message || t("Could not revoke this device."));
    }
  };

  return (
    <>
      <Card title={t("OTP & verification")}>
        <KV label={t("Phone")}>{otp.phone ? `${otp.phone} · ${otp.phone_verified ? t("Verified") : t("Not verified")}` : "—"}</KV>
        <KV label={t("Email")}>{otp.email ? `${otp.email} · ${otp.email_verified ? t("Verified") : t("Not verified")}` : "—"}</KV>
        <KV label={t("Login OTP")}>{otp.login_otp_required ? t("Required") : t("Not required")}</KV>
      </Card>

      <Card title={t("Privacy & consent controls")}>
        {Object.keys(consents).map((key) => (
          <label key={key} className="as-switch-row">
            <span>{t(labels[key] || titleCase(key))}</span>
            <button
              type="button"
              role="switch"
              aria-checked={Boolean(consents[key])}
              className={`as-switch${consents[key] ? " is-on" : ""}`}
              disabled={saveConsents.isLoading}
              onClick={() => toggleConsent(key)}
            >
              <i aria-hidden="true" />
            </button>
          </label>
        ))}
      </Card>

      <Card title={t("Login devices")}>
        {actionError ? <p className="as-form-error" role="alert">{actionError}</p> : null}
        <Table
          columns={[
            { key: "device", label: t("Device"), render: (row) => <>{row.device_name} {row.is_current ? <Badge tone="ok">{t("This device")}</Badge> : null}</> },
            { key: "last", label: t("Last used"), render: (row) => date(row.last_used_at) },
            { key: "created", label: t("Signed in"), render: (row) => date(row.created_at) },
            {
              key: "action",
              label: "",
              render: (row) =>
                row.is_current ? null : (
                  <button type="button" className="as-link-btn" disabled={revoke.isLoading} onClick={() => onRevoke(row.id)}>
                    {t("Sign out")}
                  </button>
                ),
            },
          ]}
          rows={devices}
        />
      </Card>
    </>
  );
};
