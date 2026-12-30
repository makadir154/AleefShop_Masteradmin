import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  accountApplyRank,
  accountSubmitKycDocuments,
  useAccountMutation,
} from "./accountApi";
import { Badge, Card, Empty, KV, Table, Tiles, Timeline, amount, date, localized, titleCase } from "./accountUi";

const DOCUMENT_TYPES = ["national_id", "passport", "driving_license", "utility_bill", "selfie", "other"];

/* ---------- Profile & KYC ---------- */

export const KycBody = ({ data, refetch }) => {
  const { t } = useTranslation();
  const lifecycle = data?.lifecycle || {};
  const profile = data?.kyc || {};
  const documents = data?.documents || [];
  const reviews = data?.reviews || [];
  const [docType, setDocType] = useState("national_id");
  const [docNumber, setDocNumber] = useState("");
  const [file, setFile] = useState(null);
  const [formError, setFormError] = useState("");
  const submitDocs = useAccountMutation(async () => {
    const form = new FormData();
    form.append("document_types[]", docType);
    form.append("document_numbers[]", docNumber);
    form.append("documents[]", file);
    return accountSubmitKycDocuments(form);
  });

  const statusTone = lifecycle.status === "verified" ? "ok" : lifecycle.status === "rejected" ? "bad" : "warn";

  const onUpload = async (event) => {
    event.preventDefault();
    setFormError("");
    if (!file) {
      setFormError(t("Choose a document image or PDF first."));
      return;
    }
    try {
      await submitDocs.mutateAsync();
      setFile(null);
      setDocNumber("");
      refetch();
    } catch (error) {
      setFormError(error?.response?.data?.message || t("Could not upload the document."));
    }
  };

  return (
    <>
      <Tiles
        items={[
          { label: t("Verification status"), value: titleCase(lifecycle.status || "not_submitted") },
          { label: t("Submitted at"), value: date(lifecycle.submitted_at) },
          { label: t("Reviewed at"), value: date(lifecycle.reviewed_at) },
          { label: t("Resubmissions"), value: lifecycle.resubmission_count ?? 0 },
        ]}
      />
      <Card title={t("Verification status")} extra={<Badge tone={statusTone}>{lifecycle.label || titleCase(lifecycle.status || "not_submitted")}</Badge>}>
        {lifecycle.review_note ? <p className="as-muted">{lifecycle.review_note}</p> : null}
        {lifecycle.missing_fields?.length ? (
          <p className="as-muted">
            {t("Missing fields")}: {lifecycle.missing_fields.join(", ")}
          </p>
        ) : null}
        <KV label={t("Current address")}>{profile?.current_address ? profile.current_address : "—"}</KV>
        <KV label={t("Permanent address")}>{profile?.permanent_address ? profile.permanent_address : "—"}</KV>
      </Card>

      <Card title={t("Submitted documents")}>
        <Table
          columns={[
            { key: "type", label: t("Type"), render: (row) => titleCase(row.document_type) },
            { key: "number", label: t("Number"), render: (row) => row.document_number || "—" },
            { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.status)}</Badge> },
            { key: "uploaded", label: t("Uploaded"), render: (row) => date(row.uploaded_at) },
            { key: "note", label: t("Note"), render: (row) => row.review_note || "—" },
          ]}
          rows={documents}
          empty={t("No documents submitted yet.")}
        />
      </Card>

      <Card title={t("Review history")}>
        <Timeline steps={reviews.map((row) => ({ label: `${titleCase(row.from_status || "new")} → ${titleCase(row.to_status)}`, at: row.reviewed_at, review_note: row.review_note }))} />
        {reviews.length === 0 ? <Empty>{t("No reviews yet.")}</Empty> : null}
      </Card>

      {lifecycle.status !== "verified" ? (
        <Card title={lifecycle.status === "rejected" ? t("Resubmit documents") : t("Submit documents")}>
          <form className="as-form" onSubmit={onUpload}>
            <label>
              <span>{t("Document type")}</span>
              <select value={docType} onChange={(event) => setDocType(event.target.value)}>
                {DOCUMENT_TYPES.map((type) => (
                  <option key={type} value={type}>{titleCase(type)}</option>
                ))}
              </select>
            </label>
            <label>
              <span>{t("Document number")}</span>
              <input type="text" value={docNumber} onChange={(event) => setDocNumber(event.target.value)} maxLength={96} />
            </label>
            <label>
              <span>{t("File (JPG, PNG or PDF, max 5 MB)")}</span>
              <input type="file" accept="image/jpeg,image/png,application/pdf" onChange={(event) => setFile(event.target.files?.[0] || null)} />
            </label>
            {formError ? <p className="as-form-error" role="alert">{formError}</p> : null}
            <button type="submit" className="as-btn as-btn-primary" disabled={submitDocs.isLoading}>
              {submitDocs.isLoading ? t("Uploading…") : t("Upload document")}
            </button>
          </form>
        </Card>
      ) : null}
    </>
  );
};

/* ---------- Rank journey ---------- */

export const RankJourneyBody = ({ data, refetch }) => {
  const { t } = useTranslation();
  const [selected, setSelected] = useState("");
  const [formError, setFormError] = useState("");
  const apply = useAccountMutation(() => accountApplyRank(selected || undefined));
  const ladder = data?.ladder || [];
  const applications = data?.applications || [];
  const current = data?.current_rank;

  const onApply = async (rankKey) => {
    setFormError("");
    setSelected(rankKey);
    try {
      await apply.mutateAsync();
      refetch();
    } catch (error) {
      setFormError(error?.response?.data?.message || t("Could not submit the rank application."));
    }
  };

  if (data?.available === false) return <Empty>{t("Rank journey is not available yet.")}</Empty>;
  return (
    <>
      <Tiles
        items={[
          { label: t("Current rank"), value: current ? localized(current.name) : "—" },
          { label: t("Ranks"), value: ladder.length },
          { label: t("Applications"), value: applications.length },
        ]}
      />
      {formError ? <p className="as-form-error" role="alert">{formError}</p> : null}
      <div className="as-rank-list">
        {ladder.map((rank) => (
          <Card
            key={rank.id}
            title={localized(rank.name)}
            extra={
              <>
                {rank.is_current ? <Badge tone="ok">{t("Current")}</Badge> : null}
                {rank.is_achieved ? <Badge>{t("Achieved")}</Badge> : null}
                {rank.is_next ? <Badge tone="warn">{t("Next")}</Badge> : null}
              </>
            }
          >
            <div className="as-progress" aria-label={`${Number(rank.progress_percent || 0)}%`}>
              <span style={{ width: `${Math.min(100, Number(rank.progress_percent || 0))}%` }} />
            </div>
            <small>{Number(rank.progress_percent || 0)}% · {titleCase(rank.evaluation_status)}</small>
            {rank.benefits?.length ? (
              <ul className="as-list">
                {rank.benefits.map((benefit, index) => (
                  <li key={index}>{benefit}</li>
                ))}
              </ul>
            ) : null}
            <Table
              columns={[
                { key: "metric", label: t("Requirement"), render: (row) => titleCase(row.metric) },
                { key: "target", label: t("Target"), render: (row) => `${row.operator || ">="} ${row.target}` },
                { key: "actual", label: t("Progress"), render: (row) => Number(row.actual ?? 0) },
                { key: "passed", label: t("Status"), render: (row) => <Badge tone={row.passed ? "ok" : "warn"}>{row.passed ? t("Met") : t("Pending")}</Badge> },
              ]}
              rows={rank.requirements}
              empty={t("No requirements defined.")}
            />
            {rank.application?.status ? (
              <p className="as-muted">
                {t("Application status")}: <Badge>{titleCase(rank.application.status)}</Badge>
                {rank.application.created_at ? ` · ${date(rank.application.created_at)}` : ""}
              </p>
            ) : rank.application?.can_apply ? (
              <button type="button" className="as-btn as-btn-primary" disabled={apply.isLoading} onClick={() => onApply(rank.rank_key)}>
                {apply.isLoading ? t("Submitting…") : t("Apply for this rank")}
              </button>
            ) : null}
          </Card>
        ))}
      </div>
      <Card title={t("Application history")}>
        <Table
          columns={[
            { key: "rank", label: t("Target rank"), render: (row) => localized(row.target_rank_name) || row.target_rank_key || "—" },
            { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.status)}</Badge> },
            { key: "created", label: t("Applied"), render: (row) => date(row.created_at) },
            { key: "approved", label: t("Approved"), render: (row) => date(row.approved_at) },
            { key: "reason", label: t("Reason"), render: (row) => row.reason || "—" },
          ]}
          rows={applications}
          empty={t("No rank applications yet.")}
        />
      </Card>
    </>
  );
};

/* ---------- Pro portfolio ---------- */

export const ProPortfolioBody = ({ data }) => {
  const { t } = useTranslation();
  const pro = data?.pro || {};
  const affiliate = data?.affiliate || {};
  const history = data?.upgrade_history || [];
  return (
    <>
      <Tiles
        items={[
          { label: t("Pro membership"), value: pro.is_pro ? t("Active") : t("Not active") },
          { label: t("Activated at"), value: date(pro.activated_at) },
          { label: t("Pro coins"), value: Number(pro.pro_account_coin || 0) },
          { label: t("Coins required"), value: Number(pro.coins_required || 0) },
        ]}
      />
      <Card title={t("Affiliate eligibility")} extra={<Badge tone={affiliate.eligible ? "ok" : "warn"}>{titleCase(affiliate.status || "not_requested")}</Badge>}>
        <KV label={t("Eligible")}>{affiliate.eligible ? t("Yes") : t("No")}</KV>
        <KV label={t("Requested at")}>{date(affiliate.requested_at)}</KV>
        <KV label={t("Approved at")}>{date(affiliate.approved_at)}</KV>
        <KV label={t("Referral code")}>{affiliate.ref_code || "—"}</KV>
        {affiliate.workspace_link ? (
          <a className="as-btn as-btn-primary" href={affiliate.workspace_link}>{t("Open affiliate workspace")}</a>
        ) : (
          <p className="as-muted">{t("The affiliate workspace unlocks after approval.")}</p>
        )}
      </Card>
      <Card title={t("Upgrade history")}>
        <Table
          columns={[
            { key: "event", label: t("Event"), render: (row) => titleCase(row.event) },
            { key: "coins", label: t("Coins used"), render: (row) => Number(row.coins_used || 0) },
            { key: "balance", label: t("Balance after"), render: (row) => Number(row.balance_after || 0) },
            { key: "date", label: t("Date"), render: (row) => date(row.created_at) },
          ]}
          rows={history}
          empty={t("No upgrades yet.")}
        />
      </Card>
    </>
  );
};

/* ---------- Collaboration team ---------- */

const flattenTree = (node, depth = 0, out = []) => {
  if (!node) return out;
  out.push({ ...node, key: `${node.user_id}-${depth}`, depth });
  (node.children || []).forEach((child) => flattenTree(child, depth + 1, out));
  return out;
};

export const CollaborationBody = ({ data }) => {
  const { t } = useTranslation();
  const summary = data?.summary || {};
  if (data?.available === false) return <Empty>{t("Collaboration is not available yet.")}</Empty>;
  if (!data?.access) {
    return (
      <Empty>
        {data?.message || t("Collaboration access is available to approved team members only.")}
      </Empty>
    );
  }
  const rows = flattenTree(data?.tree?.[0] || data?.tree);
  return (
    <>
      <Tiles
        items={[
          { label: t("Members"), value: summary.members ?? 0 },
          { label: t("Active"), value: summary.active ?? 0 },
          { label: t("Pending invites"), value: summary.pending ?? 0 },
          { label: t("Orders"), value: summary.total_orders ?? 0 },
          { label: t("Sales"), value: amount(summary.total_sales) },
          { label: t("Points awarded"), value: summary.total_points ?? 0 },
        ]}
      />
      <Card title={t("Team tree")}>
        {rows.length ? (
          <ul className="as-tree">
            {rows.map((node) => (
              <li key={node.key} style={{ marginInlineStart: `${node.depth * 18}px` }}>
                <b>{node.name || `#${node.user_id}`}</b> <Badge>{titleCase(node.role)}</Badge>{" "}
                <small>{t("Orders")}: {node.orders_count ?? 0} · {t("Sales")}: {amount(node.sales_amount)}</small>
              </li>
            ))}
          </ul>
        ) : (
          <Empty>{t("No team members yet.")}</Empty>
        )}
      </Card>
      <Card title={t("Member performance")}>
        <Table
          columns={[
            { key: "name", label: t("Member"), render: (row) => row.name || `#${row.user_id}` },
            { key: "role", label: t("Role"), render: (row) => titleCase(row.role) },
            { key: "status", label: t("Status"), render: (row) => <Badge>{titleCase(row.status)}</Badge> },
            { key: "orders", label: t("Orders"), render: (row) => row.orders_count ?? 0 },
            { key: "sales", label: t("Sales"), render: (row) => amount(row.sales_amount) },
            { key: "points", label: t("Points"), render: (row) => Number(row.points_awarded || 0) },
          ]}
          rows={data?.team || []}
        />
      </Card>
    </>
  );
};
