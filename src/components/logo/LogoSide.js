import CustomLogo from "./CustomLogo";
import { Stack } from "@mui/system";
import { getImageUrl } from "utils/CustomFunctions";
import { useRouter } from "next/router";

const LogoSide = ({ configData, width, height, objectFit }) => {
  const businessLogo = configData?.base_urls?.business_logo_url;
  const router = useRouter();

  // The company logo is also the "home" button: it always returns to the
  // main home page, even from a store, product or module listing page.
  const goHome = () => {
    router.push("/home");
  };

  return (
    <Stack
      direction="row"
      alignItems="center"
      width="150px"
      justifyContent="flex-start"
    >
      <button
        type="button"
        onClick={goHome}
        aria-label="AleefShop home"
        style={{
          border: 0,
          background: "none",
          padding: 0,
          cursor: "pointer",
          display: "inline-flex",
          alignItems: "center",
        }}
      >
        <CustomLogo
          atlText="logo"
          logoImg={configData?.logo_full_url}
          //height="1.5rem"
          width={width}
          height={height}
          objectFit={objectFit}
        />
      </button>
    </Stack>
  );
};

LogoSide.propTypes = {};

export default LogoSide;
