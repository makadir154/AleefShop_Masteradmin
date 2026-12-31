import { useState } from "react";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { addNewAddress, reverseGeocode } from "../adapters/checkoutAdapter";

const EMPTY_FORM = {
  name: "",
  phone: "",
  email: "",
  addressType: "Home",
  house: "",
  floor: "",
  road: "",
  address: "",
  latitude: "",
  longitude: "",
};

const LocationButton = ({ onLocated }) => {
  const { t } = useTranslation();
  const [busy, setBusy] = useState(false);
  const locate = () => {
    if (typeof navigator === "undefined" || !navigator.geolocation) {
      toast.error(t("Location is not available in this browser."));
      return;
    }
    setBusy(true);
    navigator.geolocation.getCurrentPosition(
      async (position) => {
        const { latitude, longitude } = position.coords;
        const result = await reverseGeocode({ lat: latitude, lng: longitude });
        setBusy(false);
        onLocated({
          latitude: latitude.toFixed(6),
          longitude: longitude.toFixed(6),
          address: result.address,
        });
      },
      () => {
        setBusy(false);
        toast.error(t("Could not read your location. Enter it manually."));
      },
      { enableHighAccuracy: true, timeout: 12000 }
    );
  };
  return (
    <button
      type="button"
      className="as-btn as-btn-ghost"
      onClick={locate}
      disabled={busy}
    >
      {busy ? t("Locating...") : t("Use my current location")}
    </button>
  );
};

// Address picker for signed-in customers, or plain contact/address fields for
// guests. The chosen address is built by the parent from these values.
const CheckoutAddress = ({
  signedIn,
  addresses,
  selectedId,
  onSelect,
  onAddressAdded,
  guestContact,
  setGuestContact,
  guestAddress,
  setGuestAddress,
  disabled,
}) => {
  const { t } = useTranslation();
  const [formOpen, setFormOpen] = useState(false);
  const [form, setForm] = useState(EMPTY_FORM);
  const [formError, setFormError] = useState("");
  const [saving, setSaving] = useState(false);

  const setField = (key) => (e) =>
    setForm((prev) => ({ ...prev, [key]: e.target.value }));

  const handleLocated = (located) => {
    if (signedIn && formOpen) {
      setForm((prev) => ({
        ...prev,
        latitude: located.latitude,
        longitude: located.longitude,
        address: prev.address || located.address,
      }));
      return;
    }
    setGuestAddress((prev) => ({
      ...prev,
      latitude: located.latitude,
      longitude: located.longitude,
      address: prev.address || located.address,
    }));
  };

  const saveAddress = async (e) => {
    e.preventDefault();
    setFormError("");
    const lat = Number(form.latitude);
    const lng = Number(form.longitude);
    if (!form.name.trim() || !form.phone.trim()) {
      setFormError(t("Contact name and phone are required."));
      return;
    }
    if (!form.address.trim()) {
      setFormError(t("Address is required."));
      return;
    }
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || (!lat && !lng)) {
      setFormError(t("Location is required. Use your current location or enter latitude and longitude."));
      return;
    }
    setSaving(true);
    const result = await addNewAddress({
      ...form,
      address: form.address.trim(),
      latitude: lat,
      longitude: lng,
    });
    setSaving(false);
    if (!result.ok) {
      setFormError(result.error || t("Could not save the address."));
      return;
    }
    setForm(EMPTY_FORM);
    setFormOpen(false);
    toast.success(t("Address saved"));
    await onAddressAdded();
  };

  if (signedIn) {
    return (
      <div className="as-checkout-address">
        {addresses.length === 0 && !formOpen && (
          <p className="as-muted">{t("You have no saved address yet.")}</p>
        )}
        {addresses.length > 0 && (
          <ul className="as-address-list">
            {addresses.map((address) => (
              <li key={address.id}>
                <label
                  className={`as-address-card${
                    Number(selectedId) === Number(address.id) ? " is-selected" : ""
                  }`}
                >
                  <input
                    type="radio"
                    name="checkout-address"
                    value={address.id}
                    checked={Number(selectedId) === Number(address.id)}
                    onChange={() => onSelect(address.id)}
                    disabled={disabled}
                  />
                  <span>
                    <strong>
                      {address.addressType} · {address.name}
                    </strong>
                    <small>
                      {address.phone}
                      {address.house || address.road
                        ? ` · ${[address.house, address.road].filter(Boolean).join(", ")}`
                        : ""}
                    </small>
                    <small>{address.address}</small>
                  </span>
                </label>
              </li>
            ))}
          </ul>
        )}

        {!formOpen ? (
          <button
            type="button"
            className="as-btn as-btn-ghost"
            onClick={() => setFormOpen(true)}
            disabled={disabled}
          >
            + {t("Add new address")}
          </button>
        ) : (
          <form className="as-form as-address-form" onSubmit={saveAddress} noValidate>
            <div className="as-form-grid">
              <label>
                <span>{t("Contact name")} *</span>
                <input
                  type="text"
                  value={form.name}
                  onChange={setField("name")}
                  autoComplete="name"
                  disabled={disabled}
                />
              </label>
              <label>
                <span>{t("Phone")} *</span>
                <input
                  type="tel"
                  value={form.phone}
                  onChange={setField("phone")}
                  autoComplete="tel"
                  disabled={disabled}
                />
              </label>
              <label>
                <span>{t("Email")}</span>
                <input
                  type="email"
                  value={form.email}
                  onChange={setField("email")}
                  autoComplete="email"
                  disabled={disabled}
                />
              </label>
              <label>
                <span>{t("Address type")}</span>
                <select
                  value={form.addressType}
                  onChange={setField("addressType")}
                  disabled={disabled}
                >
                  <option value="Home">{t("Home")}</option>
                  <option value="Office">{t("Office")}</option>
                  <option value="Others">{t("Others")}</option>
                </select>
              </label>
              <label>
                <span>{t("House")}</span>
                <input
                  type="text"
                  value={form.house}
                  onChange={setField("house")}
                  disabled={disabled}
                />
              </label>
              <label>
                <span>{t("Floor")}</span>
                <input
                  type="text"
                  value={form.floor}
                  onChange={setField("floor")}
                  disabled={disabled}
                />
              </label>
              <label>
                <span>{t("Road")}</span>
                <input
                  type="text"
                  value={form.road}
                  onChange={setField("road")}
                  disabled={disabled}
                />
              </label>
              <label className="is-wide">
                <span>{t("Address")} *</span>
                <textarea
                  rows={2}
                  value={form.address}
                  onChange={setField("address")}
                  disabled={disabled}
                />
              </label>
              <label>
                <span>{t("Latitude")} *</span>
                <input
                  type="number"
                  step="any"
                  inputMode="decimal"
                  value={form.latitude}
                  onChange={setField("latitude")}
                  disabled={disabled}
                />
              </label>
              <label>
                <span>{t("Longitude")} *</span>
                <input
                  type="number"
                  step="any"
                  inputMode="decimal"
                  value={form.longitude}
                  onChange={setField("longitude")}
                  disabled={disabled}
                />
              </label>
            </div>
            <div className="as-form-actions">
              <LocationButton onLocated={handleLocated} />
              <button
                type="submit"
                className="as-btn as-btn-primary"
                disabled={saving || disabled}
              >
                {saving ? t("Saving...") : t("Save address")}
              </button>
              <button
                type="button"
                className="as-btn as-btn-ghost"
                onClick={() => {
                  setFormOpen(false);
                  setFormError("");
                }}
                disabled={saving}
              >
                {t("Cancel")}
              </button>
            </div>
            {formError && (
              <p className="as-form-error" role="alert">
                {formError}
              </p>
            )}
          </form>
        )}
      </div>
    );
  }

  // Guest checkout: contact + address entered directly.
  const setContact = (key) => (e) =>
    setGuestContact((prev) => ({ ...prev, [key]: e.target.value }));
  const setAddress = (key) => (e) =>
    setGuestAddress((prev) => ({ ...prev, [key]: e.target.value }));
  return (
    <div className="as-form as-address-form">
      <div className="as-form-grid">
        <label>
          <span>{t("Contact name")} *</span>
          <input
            type="text"
            value={guestContact.name}
            onChange={setContact("name")}
            autoComplete="name"
            disabled={disabled}
          />
        </label>
        <label>
          <span>{t("Phone")} *</span>
          <input
            type="tel"
            value={guestContact.phone}
            onChange={setContact("phone")}
            autoComplete="tel"
            disabled={disabled}
          />
        </label>
        <label>
          <span>{t("Email")}</span>
          <input
            type="email"
            value={guestContact.email}
            onChange={setContact("email")}
            autoComplete="email"
            disabled={disabled}
          />
        </label>
        <label>
          <span>{t("House")}</span>
          <input
            type="text"
            value={guestAddress.house}
            onChange={setAddress("house")}
            disabled={disabled}
          />
        </label>
        <label>
          <span>{t("Floor")}</span>
          <input
            type="text"
            value={guestAddress.floor}
            onChange={setAddress("floor")}
            disabled={disabled}
          />
        </label>
        <label>
          <span>{t("Road")}</span>
          <input
            type="text"
            value={guestAddress.road}
            onChange={setAddress("road")}
            disabled={disabled}
          />
        </label>
        <label className="is-wide">
          <span>{t("Address")} *</span>
          <textarea
            rows={2}
            value={guestAddress.address}
            onChange={setAddress("address")}
            disabled={disabled}
          />
        </label>
        <label>
          <span>{t("Latitude")} *</span>
          <input
            type="number"
            step="any"
            inputMode="decimal"
            value={guestAddress.latitude}
            onChange={setAddress("latitude")}
            disabled={disabled}
          />
        </label>
        <label>
          <span>{t("Longitude")} *</span>
          <input
            type="number"
            step="any"
            inputMode="decimal"
            value={guestAddress.longitude}
            onChange={setAddress("longitude")}
            disabled={disabled}
          />
        </label>
      </div>
      <div className="as-form-actions">
        <LocationButton onLocated={handleLocated} />
      </div>
    </div>
  );
};

export default CheckoutAddress;
