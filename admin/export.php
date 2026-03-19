<div class="sidebar">
    <div style="display: flex;justify-content: space-between;margin-bottom: 20px;">
        <a href="#export" class="open-lightbox withdraw-btn btn btn-accept btn-md">Xuất file</a>
        <a href="#import" class="open-lightbox withdraw-btn btn btn-accept btn-md">Nhập file</a>
    </div>
    <?= facetwp_display('facet', 'categories'); ?>
    <div class="brand"><?= facetwp_display('facet', 'brand'); ?></div>
    <div id="export" style="padding:40px;width:400px;text-align:center" class="lightbox-by-id lightbox-content lightbox-white mfp-hide">
        <h3>Xuất file</h3>
        <?php echo facetwp_display('selections'); ?>
        <button class="btn-accept" id="export-csv">CSV</button>
        <button class="btn-accept" id="export-xlsx">Excel</button>
        <p id="export-status"></p>
    </div>
    <div id="import" style="padding:40px;width:1400px;text-align:center" class="lightbox-by-id lightbox-content lightbox-white mfp-hide">
        <h3>Nhập file</h3>
        <input type="file" id="import-file" accept=".csv, .xlsx">
        <button class="btn-accept" id="import-button">Import</button>
        <p id="import-status"></p>
        <form method="post" id="import-form" action="" style="display: none;">
            <?php if (isset($user)) {
                echo '<input type="hidden" name="user_id" value="' . $user . '" />';
            }
            if (isset($group_id))
                echo '<input type="hidden" name="group_id" value="' . $group_id . '" />';
            ?>
            <input type="hidden" name="imported-data" value="" />
            <button class="btn-accept import">Nhập dữ liệu</button>
        </form>
        <div id="import-table"></div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.3.2/papaparse.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
    jQuery(document).ready(function($) {

        $("#export-csv").on("click", function() {
            exportData("csv");
        });
        $("#export-xlsx").on("click", function() {
            exportData("xlsx");
        });

        function exportData(format) {
            let facetQuery = FWP.buildQueryString(),
                params = new URLSearchParams(facetQuery),
                filename = "filtered_products";
            if (params.has("_brand") || params.has("_categories")) {
                let brand = params.get("_brand") ? params.get("_brand") : "all";
                let categories = params.get("_categories") ? params.get("_categories") : "all";
                filename = `products_${brand}_${categories}`;
            }
            $.ajax({
                url: woocommerce_params.ajax_url,
                type: "POST",
                data: {
                    action: "export_filtered_products",
                    facet_query: facetQuery,
                    format: format
                },
                beforeSend: function() {
                    $("#export-status").html("Đang xử lý...");
                },
                success: function(response) {
                    if (response.success) {
                        let data = response.data.csv_data;
                        if (format === "csv") {
                            downloadCSV(data, filename + ".csv");
                        } else {
                            downloadXLSX(data, filename + ".xlsx");
                        }
                        $("#export-status").html("Export thành công!");
                        $("#export-popup").fadeOut();
                    } else {
                        $("#export-status").html("Lỗi: " + response.data);
                    }
                },
                error: function() {
                    $("#export-status").html("Có lỗi xảy ra.");
                }
            });
        }

        function downloadCSV(data, filename) {
            let csvContent = "data:text/csv;charset=utf-8," + data.map(e => e.join(",")).join("\n");
            let encodedUri = encodeURI(csvContent);
            let link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", filename);
            document.body.appendChild(link);
            link.click();
        }

        function downloadXLSX(data, filename) {
            let wb = XLSX.utils.book_new();
            let ws = XLSX.utils.aoa_to_sheet(data);
            XLSX.utils.book_append_sheet(wb, ws, "Sheet1");
            XLSX.writeFile(wb, filename);
        }

        $(document).on('facetwp-refresh', function() {
            $('#main').block({
                message: null,
                overlayCSS: {
                    background: '#fff',
                    opacity: 0.6
                }
            });
        });

        $(document).on('facetwp-loaded', function() {
            $('#main').unblock();
        });

        $("#import-button").on("click", function() {
            let fileInput = $("#import-file")[0].files[0];
            if (!fileInput) {
                $("#import-status").text("Vui lòng chọn file.");
                return;
            }
            let reader = new FileReader();
            reader.onload = function(e) {
                let data = e.target.result;
                let fileType = fileInput.name.split('.').pop().toLowerCase();
                if (fileType === "csv") {
                    Papa.parse(data, {
                        header: true,
                        complete: function(results) {
                            displayTable(results.data);
                        }
                    });
                } else if (fileType === "xlsx") {
                    let workbook = XLSX.read(data, {
                        type: "binary"
                    });
                    let sheetName = workbook.SheetNames[0];
                    let sheetData = XLSX.utils.sheet_to_json(workbook.Sheets[sheetName]);
                    displayTable(sheetData);
                } else {
                    $("#import-status").text("Định dạng file không hợp lệ.");
                }
            };

            if (fileInput.name.endsWith(".xlsx")) {
                reader.readAsBinaryString(fileInput);
            } else {
                reader.readAsText(fileInput);
            }
        });

        let importedData = {};

        function displayTable(data) {
            if (data.length === 0) {
                $("#import-status").text("File không có dữ liệu.");
                return;
            }
            let html = '<table border="1" style="width:100%; text-align:left;">',
                columns = Object.keys(data[0]);
            if (!columns.includes("SKU")) {
                columns.splice(1, 0, "SKU");
            }
            html += "<tr>" + columns.map(key => `<th>${key}</th>`).join("") + "</tr>";
            data.forEach(row => {
                let productID = row["Product ID"] || "";
                let affPrice = row["Affiliate Price"] || 0;
                let sku = row["SKU"] || "Không có SKU";
                if (productID)
                    importedData[productID] = affPrice;
                html += "<tr>";
                columns.forEach(key => {
                    let value = row[key] || (key === "SKU" ? sku : "");
                    if (key.toLowerCase().includes("affiliate price") || key === "AFFILIATE PRICE") {
                        html += `<td><input type="text" class="aff-price-input update-price-input" data-id="${productID}" value="${affPrice}" style="width: 100px;"></td>`;
                    } else {
                        html += `<td>${value}</td>`;
                    }
                });
                html += "</tr>";
            });
            html += "</table>";
            $("#import-table").html(html);
            $("#import-status").text("File đã tải lên thành công.");
            $("#import-form").show();
            updateHiddenField();
        }

        function updateHiddenField() {
            let formattedData = Object.entries(importedData)
                .map(([id, price]) => `${id}:${price}`)
                .join(",");

            $('input[name="imported-data"]').val(formattedData);
        }

        $(document).on("input", ".aff-price-input", function() {
            let productID = $(this).data("id");
            let newPrice = $(this).val() || 0;

            if (productID) {
                importedData[productID] = newPrice;
            }
            updateHiddenField();
        });

        $(document).on("click", ".import", function() {
            $('#main').block({
                message: null,
                overlayCSS: {
                    background: '#fff',
                    opacity: 0.6
                }
            });
        });

    });
</script>
<style>
    .facetwp-facet {
        margin-bottom: 0 !important;
    }

    .facetwp-selection-value {
        background-image: unset !important;
        pointer-events: none;
        cursor: default !important;
        font-weight: bold;
    }

    .brand .facetwp-facet-brand {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
    }

    .brand .facetwp-checkbox {
        padding: 6px 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        background: unset !important;
    }

    .brand .facetwp-checkbox.checked {
        background: unset !important;
        border-color: #ff3f1a;
        color: #ff3f1a;
    }
</style>

<?php
