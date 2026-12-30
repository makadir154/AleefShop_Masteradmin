// The redesigned storefront is the entry page; the old landing page is retired.
const Root = () => null;

export const getServerSideProps = async () => ({
  redirect: {
    destination: "/home",
    permanent: false,
  },
});

export default Root;
