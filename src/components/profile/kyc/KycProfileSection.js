import React, { useEffect, useState } from "react";
import {
  Alert, Button, Card, CardContent, CircularProgress, Grid,
  MenuItem, Stack, TextField, Typography
} from "@mui/material";
import toast from "react-hot-toast";
import MainApi from "../../../api-manage/MainApi";

const KycProfileSection = () => {
  const [countries, setCountries] = useState([]);
  const [kyc, setKyc] = useState(null);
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
      const [countryResponse, kycResponse] = await Promise.all([
        MainApi.get("/api/v1/customer/kyc/countries"),
        MainApi.get("/api/v1/customer/kyc"),
      ]);
      setCountries(countryResponse?.data?.countries || []);
      const profile = kycResponse?.data?.kyc;
      setKyc(profile || null);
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
          Current residence and permanent home address are collected separately. Your home country is used for country-specific rank rules only after KYC verification.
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
              <Button type="submit" variant="contained" disabled={saving}>
                {saving ? "Submitting..." : status === "verified" ? "Update KYC details" : "Submit KYC for review"}
              </Button>
            </Grid>
          </Grid>
        </form>
      </CardContent>
    </Card>
  );
};

export default KycProfileSection;
