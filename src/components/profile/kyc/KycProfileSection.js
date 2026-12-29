import React, { useEffect, useState } from "react";
import {
  Alert, Box, Button, Card, CardContent, CircularProgress, Grid,
  MenuItem, Stack, TextField, Typography, Divider
} from "@mui/material";
import toast from "react-hot-toast";
import MainApi from "../../../api-manage/MainApi";

const KycProfileSection = () => {
  const [countries, setCountries] = useState([]);
  const [kyc, setKyc] = useState(null);
  const [history, setHistory] = useState([]);
  const [featurePolicy, setFeaturePolicy] = useState({ enabled: true, required: false });
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [values, setValues] = useState({
    mobile_country_iso2: "",
    current_country_id: "",
    current_address: "",
    home_country_id: "",
    permanent_address: "",
  });

  const load = async () => {
    setLoading(true);
    try {
      const [countryResponse, kycResponse, historyResponse, featureResponse] = await Promise.all([
        MainApi.get("/api/v1/customer/kyc/countries"),
        MainApi.get("/api/v1/customer/kyc"),
        MainApi.get("/api/v1/customer/kyc/history"),
        MainApi.get("/api/v1/customer/features"),
      ]);
      setCountries(countryResponse?.data?.countries || []);
      const profile = kycResponse?.data?.kyc;
      setKyc(profile || null);
      setHistory(historyResponse?.data?.history || []);
      setFeaturePolicy(featureResponse?.data?.features?.["customer.kyc"] || { enabled: true, required: false });
      if (profile) {
        setValues({
          mobile_country_iso2: profile.mobile_country_iso2 || "",
          current_country_id: profile.current_country_id || "",
          current_address: profile.current_address || "",
          home_country_id: profile.home_country_id || "",
          permanent_address: profile.permanent_address || "",
        });
      }
    } catch (error) {
      toast.error(error?.response?.data?.message || "Unable to load KYC profile");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); }, []);

  const update = (field) => (event) =>
    setValues((previous) => ({ ...previous, [field]: event.target.value }));

  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    try {
      const response = await MainApi.post("/api/v1/customer/kyc", values);
      setKyc(response?.data?.kyc || null);
      toast.success(response?.data?.message || "KYC submitted");
      await load();
    } catch (error) {
      const errors = error?.response?.data?.errors;
      toast.error(
        errors ? Object.values(errors).flat().join(" ") :
        error?.response?.data?.message || "KYC submission failed"
      );
    } finally {
      setSaving(false);
    }
  };

  if (loading) return <Stack alignItems="center" py={3}><CircularProgress /></Stack>;
  if (featurePolicy.enabled === false) return null;

  const status = kyc?.status || "incomplete";
  const statusText = {
    incomplete: "Not submitted",
    pending: "Pending review",
    verified: "Verified",
    rejected: "Needs correction",
  }[status] || status;

  return (
    <Card sx={{ mt: 3, width: "100%" }}>
      <CardContent>
        <Stack direction={{ xs: "column", sm: "row" }} justifyContent="space-between" spacing={1} mb={2}>
          <Typography variant="h6" fontWeight={700}>KYC & Address Verification</Typography>
          <Alert severity={status === "verified" ? "success" : status === "rejected" ? "warning" : "info"} sx={{ py: 0 }}>
            {statusText}
          </Alert>
        </Stack>
        <Typography variant="body2" color="text.secondary" mb={2}>
          Current residence and permanent home address are collected separately. {featurePolicy.required ? "KYC is required by the policy that applies to your account." : "KYC is optional for your account unless an eligible service requires verification."} Your home country is used for country-specific rank rules only after KYC verification.
        </Typography>
        {kyc?.review_note && <Alert severity="warning" sx={{ mb: 2 }}>{kyc.review_note}</Alert>}
        <form onSubmit={submit}>
          <Grid container spacing={2}>
            <Grid item xs={12} md={6}>
              <TextField select fullWidth label="Mobile country (optional suggestion)" value={values.mobile_country_iso2} onChange={update("mobile_country_iso2")}>
                <MenuItem value="">Select mobile country</MenuItem>
                {countries.map((country) => <MenuItem key={country.id} value={country.iso2}>{country.name} (+{country.phone_code})</MenuItem>)}
              </TextField>
            </Grid>
            <Grid item xs={12} md={6}>
              <TextField select required fullWidth label="Current residence country" value={values.current_country_id} onChange={update("current_country_id")}>
                <MenuItem value="">Select current country</MenuItem>
                {countries.map((country) => <MenuItem key={country.id} value={country.id}>{country.name}</MenuItem>)}
              </TextField>
            </Grid>
            <Grid item xs={12}>
              <TextField required fullWidth multiline minRows={2} label="Full current address" value={values.current_address} onChange={update("current_address")} />
            </Grid>
            <Grid item xs={12} md={6}>
              <TextField select required fullWidth label="Home / permanent country" value={values.home_country_id} onChange={update("home_country_id")}>
                <MenuItem value="">Select home country</MenuItem>
                {countries.map((country) => <MenuItem key={country.id} value={country.id}>{country.name}</MenuItem>)}
              </TextField>
            </Grid>
            <Grid item xs={12}>
              <TextField required fullWidth multiline minRows={2} label="Full permanent address" value={values.permanent_address} onChange={update("permanent_address")} />
            </Grid>
            <Grid item xs={12}>
              <Button type="submit" variant="contained" disabled={saving || status === "pending"}>
                {saving ? "Submitting..." : status === "pending" ? "Awaiting review" : status === "rejected" ? "Resubmit corrected KYC" : status === "verified" ? "Update KYC details" : "Submit KYC for review"}
              </Button>
              {status === "pending" && (
                <Typography variant="caption" color="text.secondary" display="block" mt={1}>
                  Your submission is being reviewed. You can resubmit after the reviewer requests a correction.
                </Typography>
              )}
            </Grid>
          </Grid>
        </form>
        <Divider sx={{ my: 3 }} />
        <Typography variant="subtitle1" fontWeight={700} mb={1}>Review history</Typography>
        {history.length === 0 ? (
          <Typography variant="body2" color="text.secondary">No review decisions have been recorded yet.</Typography>
        ) : (
          <Stack spacing={1.5}>
            {history.map((entry, index) => (
              <Box key={entry.created_at + "-" + index} sx={{ pl: 1.5, borderLeft: "3px solid", borderColor: "divider" }}>
                <Typography variant="body2" fontWeight={600}>
                  {String(entry.from_status || "").replace(/_/g, " ")} → {String(entry.to_status || "").replace(/_/g, " ")}
                </Typography>
                <Typography variant="caption" color="text.secondary">
                  {entry.created_at ? new Date(entry.created_at).toLocaleString() : ""}
                </Typography>
                {entry.review_note && <Typography variant="body2" mt={0.5}>{entry.review_note}</Typography>}
              </Box>
            ))}
          </Stack>
        )}
      </CardContent>
    </Card>
  );
};

export default KycProfileSection;
