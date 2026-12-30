import { useEffect, useRef } from "react";
import { useDispatch, useSelector } from "react-redux";
import { setCartList } from "redux/slices/cart";
import useGetAllCartList from "api-manage/hooks/react-query/add-cart/useGetAllCartList";
import useGetGuest from "api-manage/hooks/react-query/guest/useGetGuest";
import { handleProductValueWithOutDiscount } from "utils/CustomFunctions";
import { getModule } from "helper-functions/getLanguage";

export const getSelectedVariations = (variations) => {
  const selectedItem = [];
  variations?.forEach((item, index) => {
    item?.values?.forEach((value, optionIndex) => {
      if (value?.isSelected) {
        selectedItem.push({
          choiceIndex: index,
          isSelected: value?.isSelected,
          label: value?.label,
          optionIndex,
          optionPrice: value?.optionPrice,
        });
      }
    });
  });
  return selectedItem;
};

const getOtherModuleVariation = (itemVariations, selectedVariation) => {
  const selectedItem = [];
  itemVariations?.forEach((item) => {
    selectedVariation?.forEach((sVari) => {
      if (sVari?.type === item?.type) selectedItem.push(item);
    });
  });
  return selectedItem;
};

// Same cart normalisation the old header ran on every page, so the cart
// drawer and badge keep working under the new shell header.
export default function useShellCart() {
  const dispatch = useDispatch();
  const { selectedModule } = useSelector((state) => state.utilsData);
  const guestIdRef = useRef(null);
  if (typeof window !== "undefined") {
    guestIdRef.current = localStorage.getItem("guest_id");
  }

  const { data: guestData, refetch: guestRefetch } = useGetGuest();

  useEffect(() => {
    if (!guestIdRef.current) guestRefetch();
  }, [guestRefetch]);

  useEffect(() => {
    if (guestData?.guest_id) {
      localStorage.setItem("guest_id", guestData.guest_id);
      guestIdRef.current = guestData.guest_id;
    }
  }, [guestData]);

  const { data, refetch: cartListRefetch, isLoading } = useGetAllCartList(
    guestIdRef.current
  );

  useEffect(() => {
    cartListRefetch();
  }, [selectedModule?.module_type, cartListRefetch]);

  useEffect(() => {
    if (!data) return;
    const cartList = (Array.isArray(data) ? data : []).map((item) => ({
      ...item?.item,
      cartItemId: item?.id,
      totalPrice:
        handleProductValueWithOutDiscount({
          ...item?.item,
          selectedOption:
            getModule()?.module_type !== "food"
              ? getOtherModuleVariation(item?.item?.variations, item?.variation)
              : [],
        }) * item?.quantity,
      selectedAddons: item?.item?.addons,
      quantity: item?.quantity,
      coin: item?.coin,
      food_variations: item?.item?.food_variations,
      itemBasePrice: item?.item?.price,
      selectedOption:
        getModule()?.module_type !== "food"
          ? getOtherModuleVariation(item?.item?.variations, item?.variation)
          : getSelectedVariations(item?.item?.food_variations),
    }));
    dispatch(setCartList(cartList));
  }, [data, dispatch]);

  return { isLoading, cartListRefetch };
}
