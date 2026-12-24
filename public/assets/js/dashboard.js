$(function () {
  function storeUrl(storeId) {
    var url = new URL(window.location.href);

    if (storeId) {
      url.searchParams.set("store", storeId);
    } else {
      url.searchParams.delete("store");
    }

    return url.toString();
  }

  $(".select2-store")
    .select2({
      allowClear: true,
      placeholder: "All stores",
    })
    .on("select2:select", function () {
      location.assign(storeUrl($(this).val()));
    })
    .on("select2:unselect", function () {
      location.assign(storeUrl(""));
    });
});
