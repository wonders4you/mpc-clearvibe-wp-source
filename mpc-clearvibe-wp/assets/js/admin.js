/* global spmcAdmin, jQuery */
(function ($) {
	"use strict";

	$(function () {
		function updateAbilitiesCount(section) {
			var total = section.find(".spmc-abilities-grid input[type=checkbox]").length;
			var enabled = section.find(".spmc-abilities-grid input[type=checkbox]:checked").length;
			var template = (spmcAdmin && spmcAdmin.disabledCount) ? spmcAdmin.disabledCount : "%1$d / %2$d disabled";
			section.find(".spmc-abilities-count").text(
				template.replace("%1$d", total - enabled).replace("%2$d", total)
			);
		}

		function syncCategoryUi(section, categoryEnabled) {
			section.toggleClass("spmc-disabled", !categoryEnabled);
			section.find(".spmc-enable-all-abilities, .spmc-disable-all-abilities").prop("disabled", !categoryEnabled);
			var btn = section.find(".spmc-toggle-category-btn");
			if (categoryEnabled) {
				btn.removeClass("button-primary").text(spmcAdmin.disableCategory);
			} else {
				btn.addClass("button-primary").text(spmcAdmin.enableCategory);
			}
		}

		$(".spmc-category-toggle").on("click", function (e) {
			e.stopPropagation();
		});

		$(".spmc-category-toggle input[type=checkbox]").on("change", function () {
			syncCategoryUi($(this).closest(".spmc-category-section"), $(this).is(":checked"));
		});

		$("#spmc-select-all-categories").on("click", function (e) {
			e.preventDefault();
			var checkboxes = $(".spmc-category-toggle input[type=checkbox]");
			var allChecked = checkboxes.length === checkboxes.filter(":checked").length;
			if (allChecked) {
				if (spmcAdmin.confirmDisableAll && !window.confirm(spmcAdmin.confirmDisableAll)) {
					return;
				}
				checkboxes.prop("checked", false).trigger("change");
				$(this).text(spmcAdmin.enableAllCats);
			} else {
				checkboxes.prop("checked", true).trigger("change");
				$(this).text(spmcAdmin.disableAllCats);
			}
		});

		$(".spmc-toggle-category-btn").on("click", function (e) {
			e.preventDefault();
			var checkbox = $(this).closest(".spmc-category-section").find(".spmc-category-toggle input[type=checkbox]");
			checkbox.prop("checked", !checkbox.is(":checked")).trigger("change");
		});

		$(".spmc-enable-all-abilities").on("click", function (e) {
			e.preventDefault();
			var section = $(this).closest(".spmc-category-section");
			section.find(".spmc-abilities-grid input[type=checkbox]").prop("checked", true).trigger("change");
		});

		$(".spmc-disable-all-abilities").on("click", function (e) {
			e.preventDefault();
			var section = $(this).closest(".spmc-category-section");
			section.find(".spmc-abilities-grid input[type=checkbox]").prop("checked", false).trigger("change");
		});

		$(".spmc-abilities-grid input[type=checkbox]").on("change", function () {
			updateAbilitiesCount($(this).closest(".spmc-category-section"));
		});

		var previewAllowed = null;

		function applyAbilityFilter() {
			var q = $.trim($("#spmc-filter-abilities").val()).toLowerCase();
			var visibleSections = 0;

			$(".spmc-category-section").each(function () {
				var section = $(this);
				var catText = ((section.data("label") || "") + " " + (section.data("category") || "")).toLowerCase();
				var catHit = !q || catText.indexOf(q) !== -1;
				var anyItem = false;

				section.find(".spmc-ability-item").each(function () {
					var item = $(this);
					var name = item.data("name") || "";
					var itemText = (
						name + " " +
						(item.data("type") || "") + " " +
						(item.data("label") || "") + " " +
						(item.data("description") || "")
					).toLowerCase();
					var matchFilter = !q || catHit || itemText.indexOf(q) !== -1;
					var matchPreview = previewAllowed === null || previewAllowed.indexOf(name) !== -1;
					var show = matchFilter && matchPreview;
					item.toggle(show);
					if (show) {
						anyItem = true;
					}
				});

				var showSection = anyItem || (!q && previewAllowed === null && catHit);
				if (previewAllowed !== null) {
					showSection = anyItem;
				}
				section.toggle(showSection);
				if (showSection) {
					visibleSections += 1;
					if (q || previewAllowed !== null) {
						section.prop("open", true);
					} else {
						section.prop("open", section.data("defaultOpen") === 1);
					}
				}
			});

			var empty = (q !== "" || previewAllowed !== null) && visibleSections === 0;
			$("#spmc-filter-empty").prop("hidden", !empty);
		}

		$("#spmc-filter-abilities").on("input search", applyAbilityFilter);

		$("#spmc-preview-role").on("change", function () {
			var role = $(this).val();
			var banner = $("#spmc-preview-banner");
			if (!role) {
				previewAllowed = null;
				banner.prop("hidden", true).text("");
				applyAbilityFilter();
				return;
			}
			banner.prop("hidden", false).text(spmcAdmin.previewBanner || "");
			$.post(spmcAdmin.ajaxUrl, {
				action: "spmc_preview_role",
				nonce: spmcAdmin.previewNonce,
				role: role
			}, function (resp) {
				if (resp && resp.success && resp.data && resp.data.allowed) {
					previewAllowed = resp.data.allowed;
				} else {
					previewAllowed = [];
				}
				applyAbilityFilter();
			}, "json").fail(function () {
				previewAllowed = [];
				applyAbilityFilter();
			});
		});

		var abilitiesForm = $("#spmc-abilities-form");
		function formSnapshot() {
			return abilitiesForm.find("input[type=checkbox]").map(function () {
				return this.name + "=" + this.value + ":" + (this.checked ? "1" : "0");
			}).get().join("|");
		}
		var initialSnapshot = formSnapshot();
		var isDirty = false;

		function setDirty(dirty) {
			isDirty = dirty;
			$("#spmc-unsaved").prop("hidden", !dirty);
		}

		abilitiesForm.on("change", "input[type=checkbox]", function () {
			setDirty(formSnapshot() !== initialSnapshot);
		});
		abilitiesForm.on("submit", function () {
			setDirty(false);
		});
		$(window).on("beforeunload", function (e) {
			if (!isDirty) {
				return;
			}
			e.preventDefault();
			e.returnValue = "";
		});

		var allowedTabs = { abilities: true, audit: true, bots: true, logs: true };

		function switchTab(tab) {
			if (!allowedTabs[tab]) {
				return;
			}
			$(".spmc-tab-link").removeClass("nav-tab-active").removeAttr("aria-current");
			$(".spmc-tab-link").filter(function () {
				return $(this).data("tab") === tab;
			}).addClass("nav-tab-active").attr("aria-current", "page");
			$(".spmc-tab-content").removeClass("active");
			$("#spmc-tab-" + tab).addClass("active");

			var url = new URL(window.location.href);
			url.searchParams.set("tab", tab);
			url.hash = "";
			var next = url.pathname + url.search;
			if (history.replaceState) {
				history.replaceState(null, null, next);
			}
			$('input[name="_wp_http_referer"]').val(next);
		}

		$(".spmc-tab-link").on("click", function (e) {
			e.preventDefault();
			switchTab($(this).data("tab"));
		});

		// Old #audit bookmarks → ?tab=audit (query survives options.php redirect).
		if (!new URLSearchParams(window.location.search).get("tab") && window.location.hash) {
			var hash = window.location.hash.replace(/^#/, "");
			if (allowedTabs[hash]) {
				switchTab(hash);
			}
		}

		$("#spmc-load-more-logs").on("click", function (e) {
			e.preventDefault();
			var btn = $(this);
			var offset = parseInt(btn.data("offset"), 10);
			var loadMoreLabel = spmcAdmin.loadMore;
			btn.prop("disabled", true).text(spmcAdmin.loading);
			var payload = {
				action: "spmc_load_logs",
				nonce: spmcAdmin.loadLogsNonce,
				offset: offset
			};
			$("#spmc-log-filters").find("input, select").each(function () {
				if (!this.name || this.name === "page" || this.name === "tab") {
					return;
				}
				if (this.value) {
					payload[this.name] = this.value;
				}
			});
			$.post(spmcAdmin.ajaxUrl, payload, function (resp) {
				var data = (resp && resp.data) ? resp.data : null;
				if (!resp || !resp.success || !data) {
					btn.prop("disabled", false).text(loadMoreLabel);
					return;
				}
				if (data.html) {
					$("#spmc-log-rows").append(data.html);
				}
				var loaded = parseInt(data.loaded, 10);
				btn.data("offset", loaded);
				$("#spmc-log-loaded").text(loaded);
				if (data.has_more) {
					btn.prop("disabled", false).text(loadMoreLabel + " (" + loaded + " / " + data.total + ")");
				} else {
					var done = $("<p>").css({ "text-align": "center", color: "#646970" }).text(data.total + " " + spmcAdmin.totalLoaded);
					btn.replaceWith(done);
				}
			}, "json").fail(function () {
				btn.prop("disabled", false).text(loadMoreLabel);
			});
		});

		$("#spmc_bot_full_access").on("change", function () {
			$("#spmc-bot-scopes").toggleClass("is-locked", this.checked);
		});

		$("#spmc-bot-ability-filter").on("input search", function () {
			var q = $.trim($(this).val()).toLowerCase();
			$("#spmc-bot-ability-grid label").each(function () {
				var el = $(this);
				var hay = ((el.data("name") || "") + " " + (el.data("label") || "") + " " + el.text()).toLowerCase();
				el.toggle(!q || hay.indexOf(q) !== -1);
			});
		});

		$("#spmc-copy-bot-password").on("click", function () {
			var field = document.getElementById("spmc-bot-password-value");
			if (!field) {
				return;
			}
			field.select();
			field.setSelectionRange(0, 99999);
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(field.value);
			} else if (document.execCommand) {
				document.execCommand("copy");
			}
		});
	});
})(jQuery);
