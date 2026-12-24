$(function () {
  $(".report-datatable").each(function () {
    var $table = $(this);

    if ($.fn.DataTable.isDataTable(this)) {
      return;
    }

    var title = $table.data("title") || document.title;
    var $card = $table.closest(".report-table-card");

    var table = $table.DataTable({
      dom: "fBtlpi",
      buttons: [
        {
          extend: "print",
          text: '<i class="fa fa-print"></i>',
          className: "btn btn-light",
          title: title,
        },
        "spacer",
        {
          extend: "excel",
          text: '<i class="fa fa-file-excel text-success"></i>',
          className: "btn btn-light",
          title: title,
        },
        "spacer",
        {
          extend: "pdf",
          text: '<i class="fa fa-file-pdf text-danger"></i>',
          className: "btn btn-light",
          title: title,
        },
      ],
      pagingType: "numbers",
      ordering: true,
      order: [],
      pageLength: 25,
      language: {
        search: " ",
        sLengthMenu: "_MENU_",
        searchPlaceholder: "Search...",
        info: "_START_ - _END_ of _TOTAL_ items",
      },
      initComplete: function () {
        $card.find(".dataTables_filter").first().appendTo($card.find(".search-input"));
      },
    });

    table.buttons().container().appendTo($card.find(".wordset"));
  });
});
