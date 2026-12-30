import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";

// Step-by-step navigation for every inner page:
// store/seller page -> that module's store listing -> main home page.
// The Home button and the header logo jump straight to /home at any depth.
const BackHomeBar = () => {
  const { t } = useTranslation();
  const router = useRouter();

  const path = router.pathname || "/";
  const asPath = (router.asPath || "/").split("?")[0];
  if (
    path === "/" ||
    path === "/home" ||
    path === "/404" ||
    path === "/500" ||
    path === "/maintainance"
  ) {
    return null;
  }

  const goBack = () => {
    if (asPath.startsWith("/store/")) {
      router.push("/store");
      return;
    }
    if (asPath === "/store") {
      router.push("/home");
      return;
    }
    if (typeof window !== "undefined" && window.history.length > 1) {
      router.back();
    } else {
      router.push("/home");
    }
  };

  const goHome = () => {
    router.push("/home");
  };

  return (
    <nav className="as-backbar" aria-label={t("Page navigation")}>
      <button type="button" className="as-back-btn" onClick={goBack}>
        <span aria-hidden="true">&#8249;</span> {t("Back")}
      </button>
      <button type="button" className="as-back-btn" onClick={goHome}>
        {t("Home")}
      </button>
    </nav>
  );
};

export default BackHomeBar;
