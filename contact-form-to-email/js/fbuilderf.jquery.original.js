jQuery(function($) {
	$.extend({
		stringifyXX: function stringifyXX(obj, urlencode) {
			var t = typeof obj;
			if (t !== "object" || obj === null) {
				var prim = (t === "string") ? JSON.stringify(obj) : String(obj);
				return urlencode ? encodeURI(prim.replace(/&/g, "%26")) : prim;
			}
			var n, v, json = [], arr = Array.isArray(obj);
			for (n in obj) {
				v = obj[n];
				t = typeof v;
				if (t !== "function" && typeof v !== "undefined") {
					if (t === "string") {
						v = JSON.stringify(v);
					} else if (t === "object" && v !== null) {
						v = $.stringifyXX(v, false);
					}
					json.push((arr ? "" : JSON.stringify(n) + ":") + String(v));
				}
			}
			var res = (arr ? "[" : "{") + json.join(",") + (arr ? "]" : "}");
			return urlencode ? encodeURI(res.replace(/&/g, "%26")) : res;
		}
	});
});

jQuery(window).on('load', function() {
(function($) {

	var fieldIcons = {
		ftext: "📝", femail: "✉️", ftextarea: "¶", facceptance: "☑️",
		fnumber: "🔢", fdate: "📅", fcurrency: "💲", fcheck: "✅",
		fradio: "🔘", fdropdown: "▾", ffile: "📎", fpassword: "🔒",
		fPhone: "📞", fCommentArea: "💬", fhidden: "👁️‍🗨️", fSectionBreak: "➖",
		fPageBreak: "📄", fsummary: "📋", fMedia: "🖼️", fButton: "🔘",
		fhtml: "🌐", ffieldset: "🗂️", fdiv: "⬜"
	};

	$.fn.CFTEfbuilder = function(options) {
		var opt = $.extend({}, {
			typeList: [
				{id:"ftext",name:"Single Line"},
				{id:"fnumber",name:"Number"},
				{id:"femail",name:"Email"},
				{id:"fdate",name:"Date Time"},
				{id:"ftextarea",name:"Text Area"},
				{id:"fcurrency",name:"Currency"},
				{id:"fcheck",name:"Checkboxes"},
				{id:"fradio",name:"Radio Buttons"},
				{id:"fdropdown",name:"Dropdown"},
				{id:"ffile",name:"Upload File"},
				{id:"fpassword",name:"Password"},
				{id:"fPhone",name:"Phone field"},
				{id:"fCommentArea",name:"Instruct. Text"},
				{id:"fhidden",name:"Hidden"},
				{id:"fSectionBreak",name:"Section break"},
				{id:"fPageBreak",name:"Page break"},
				{id:"fsummary",name:"Summary"},
				{id:"fMedia",name:"Media"},
				{id:"fButton",name:"Button"},
				{id:"fhtml",name:"HTML content"},
				{id:"facceptance",name:"Accept / GDPR"},
				{id:"category",name:"Container Controls"},
				{id:"ffieldset",name:"Fieldset"},
				{id:"fdiv",name:"Div"},
				{id:"category",name:"Form Controls with Datasource Connection"},
				{id:"ftextds",name:"Line Text DS"},
				{id:"femailds",name:"Email DS"},
				{id:"ftextareads",name:"Text Area DS"},
				{id:"fcheckds",name:"Checkboxes DS"},
				{id:"fradiods",name:"Radio Btns DS"},
				{id:"fPhoneds",name:"Phone DS"},
				{id:"fdropdownds",name:"Dropdown DS"},
				{id:"fhiddends",name:"Hidden DS"},
				{id:"fnumberds",name:"Number DS"},
				{id:"fcurrencyds",name:"Currency DS"}
			],
			pub: false,
			identifier: "",
			title: ""
		}, options, true);

		if (opt.pub) {
			opt.messages = $.extend({
				previous: "Previous",
				next: "Next",
				page: "Page",
				of: "of",
				required: "This field is required.",
				email: "Please enter a valid email address.",
				datemmddyyyy: "Please enter a valid date with this format(mm/dd/yyyy)",
				dateddmmyyyy: "Please enter a valid date with this format(dd/mm/yyyy)",
				number: "Please enter a valid number.",
				digits: "Please enter only digits.",
				maxlength: $.validator.format("Please enter no more than {0} characters"),
				minlength: $.validator.format("Please enter at least {0} characters."),
				equalTo: "Please enter the same value again.",
				max: $.validator.format("Please enter a value less than or equal to {0}."),
				min: $.validator.format("Please enter a value greater than or equal to {0}.")
			}, opt.messages);
			opt.messages.max = $.validator.format(opt.messages.max);
			opt.messages.min = $.validator.format(opt.messages.min);
			$.extend($.validator.messages, opt.messages);
		}

		function getNameByIdFromType(id) {
			for (var i = 0; i < opt.typeList.length; i++) {
				if (opt.typeList[i].id == id) return opt.typeList[i].name;
			}
			return "";
		}

		function htmlEncode(value) {
			if (value === null || typeof value === "undefined") return "";
			value = $('<div/>').text(String(value)).html();
			return value.replace(/"/g, "&quot;").replace(/'/g, "&#039;");
		}

		/* Build Field Palette in Admin Mode */
		if (!opt.pub) {
			var freeIds = ["ftext", "femail", "ftextarea", "facceptance"];
			var availHtml = '<div class="cfte-palette-section-title"><span>Available Fields</span><span>Drag or Click</span></div><div class="cfte-palette-grid">';
			var proHtml   = '<div class="cfte-palette-section-title"><span>Pro Fields</span><span>Upgrade</span></div><div class="cfte-palette-grid">';

			for (var i = 0; i < opt.typeList.length; i++) {
				var t = opt.typeList[i];
				var icon = fieldIcons[t.id] || "🔹";
				if (t.id === "category") {
					proHtml += '</div><div class="cfte-palette-section-title">' + htmlEncode(t.name) + '</div><div class="cfte-palette-grid">';
				} else if (freeIds.indexOf(t.id) !== -1) {
					availHtml += '<div class="button width40 itemForm" id="' + t.id + '" title="Drag to canvas or click to add">' +
						'<span class="cfte-field-label-wrap"><span class="cfte-field-icon">' + icon + '</span><span>' + htmlEncode(t.name) + '</span></span>' +
						'<span class="cfte-drag-grip">⠿</span></div>';
				} else {
					proHtml += '<div class="button width40 n" id="' + t.id + '" title="Available in Pro version">' +
						'<span class="cfte-field-label-wrap"><span class="cfte-field-icon">' + icon + '</span><span>' + htmlEncode(t.name) + '</span></span>' +
						'<span class="cfte-pro-pill">PRO</span></div>';
				}
			}
			availHtml += '</div>';
			proHtml   += '</div><div class="clearer"></div>';
			$("#tabs-1").html(availHtml + proHtml);
		}

		var items = [];
		var itemSelected = -2;
		var pendingDropIndex = null;

		function editItem(id) {
			id = parseInt(id, 10);
			if (isNaN(id) || !items[id]) return;
			if (!opt.pub) $('#tabs').tabs("option", "active", 1);
			try { $('#tabs-2').html(items[id].showAllSettings()); } catch (e) {}
			itemSelected = id;

			$("#tabs-2 .helpfbuilder").off("click").on("click", function(e) {
				e.preventDefault();
				var $box = $(this).next(".cfte-help-box");
				if ($box.length) {
					$box.slideToggle(150);
				} else {
					alert($(this).attr("text"));
				}
			});
			$("#sValue").on("keyup change", function() { items[id].value = $(this).val(); reloadItems(); });
			$("#sURL").on("keyup change", function() { items[id].url = $(this).val(); reloadItems(); });
			$("#sMessage").on("keyup change", function() { items[id].message = $(this).val(); reloadItems(); });
			$("#sMinDate").on("change", function() { items[id].minDate = $(this).val(); reloadItems(); });
			$("#sMaxDate").on("change", function() { items[id].maxDate = $(this).val(); reloadItems(); });
			$("#sDefaultDate").on("change", function() { items[id].defaultDate = $(this).val(); reloadItems(); });
			$("#sTitle").on("keyup change", function() {
				items[id].title = $(this).val();
				reloadItems();
			});
			$("#sName").on("keyup change", function() { items[id].name = $(this).val(); reloadItems(); });
			$("#sShortlabel").on("keyup change", function() { items[id].shortlabel = $(this).val(); reloadItems(); });
			$("#sPredefined").on("keyup change", function() { items[id].predefined = $(this).val(); reloadItems(); });
			$("#sPredefinedClick").on("click", function() { items[id].predefinedClick = $(this).is(':checked'); reloadItems(); });
			$("#sEq").on("keyup change", function() { items[id].eq = $(this).val(); reloadItems(); });
			$("#sSuffix").on("keyup change", function() { items[id].suffix = $(this).val(); reloadItems(); });
			$("#sPrefix").on("keyup change", function() { items[id].prefix = $(this).val(); reloadItems(); });
			$("#sDecimalSymbol").on("keyup change", function() { items[id].decimalsymbol = $(this).val(); reloadItems(); });
			$("#sGroupingSymbol").on("keyup change", function() { items[id].groupingsymbol = $(this).val(); reloadItems(); });
			$("#sDropdownRange").on("keyup change", function() { items[id].dropdownRange = $(this).val(); reloadItems(); });
			$("#sRequired").on("click", function() { items[id].required = $(this).is(':checked'); reloadItems(); });
			$("#sReadOnly").on("click", function() { items[id].readonly = $(this).is(':checked'); reloadItems(); });
			$("#sShowDropdown").on("click", function() {
				items[id].showDropdown = $(this).is(':checked');
				$("#divdropdownRange").toggle($(this).is(':checked'));
				reloadItems();
			});
			$("#sSize").on("change", function() { items[id].size = $(this).val(); reloadItems(); });
			$("#sFormat").on("change", function() { items[id].dformat = $(this).val(); reloadItems(); });
			$("#sLayout").on("change", function() { items[id].layout = $(this).val(); reloadItems(); });
			$("#sMin").on("change keyup", function() { items[id].min = $(this).val(); reloadItems(); });
			$("#sMax").on("change keyup", function() { items[id].max = $(this).val(); reloadItems(); });
			$("#sMinlength").on("change keyup", function() { items[id].minlength = $(this).val(); reloadItems(); });
			$("#sMaxlength").on("change keyup", function() { items[id].maxlength = $(this).val(); reloadItems(); });
			$("#sEqualTo").on("change", function() { items[id].equalTo = $(this).val(); reloadItems(); });
			$("#sUserhelp").on("keyup change", function() { items[id].userhelp = $(this).val(); reloadItems(); });
			$("#sUserhelpTooltip").on("click", function() { items[id].userhelpTooltip = $(this).is(':checked'); reloadItems(); });
			$("#sCsslayout").on("keyup change", function() { items[id].csslayout = $(this).val(); reloadItems(); });

			$('.equalTo').each(function() {
				var str = '<option value="" ' + (("" == $(this).attr("dvalue")) ? "selected" : "") + '>-- None --</option>';
				for (var i = 0; i < items.length; i++) {
					if ((items[i].ftype == "ftext" || items[i].ftype == "femail" || items[i].ftype == "fpassword") && (items[i].name != $(this).attr("dname"))) {
						str += '<option value="' + items[i].name + '" ' + ((items[i].name == $(this).attr("dvalue")) ? "selected" : "") + '>' + htmlEncode(items[i].title) + '</option>';
					}
				}
				$(this).html(str);
			});
		}

		function editForm() {
			$('#tabs-3').html(theForm.showAllSettings());
			itemSelected = -1;
			$("#fTitle").on("keyup change", function() { theForm.title = $(this).val(); reloadItems(); });
			$("#fDescription").on("keyup change", function() { theForm.description = $(this).val(); reloadItems(); });
			$("#fLayout").on("change", function() { theForm.formlayout = $(this).val(); reloadItems(); });
		}

		function removeItem(index) {
			index = parseInt(index, 10);
			items.splice(index, 1);
			for (var i = 0; i < items.length; i++) items[i].index = i;
			itemSelected = -2;
			$('#tabs').tabs("option", "active", 0);
			reloadItems();
		}

		function duplicateItem(index) {
			index = parseInt(index, 10);
			if (!items[index]) return;
			var src = items[index];
			var clone = createFieldInstance(src.ftype);
			if (!clone) return;

			var maxN = 0;
			for (var i = 0; i < items.length; i++) {
				var n1 = parseInt(String(items[i].name).replace(/fieldname/g, ""), 10);
				if (!isNaN(n1) && n1 > maxN) maxN = n1;
			}
			var rawCopy = $.parseJSON($.stringifyXX(src, false));
			$.extend(clone, rawCopy, {
				name: "fieldname" + (maxN + 1),
				title: src.title + " (Copy)"
			});
			items.splice(index + 1, 0, clone);
			for (var j = 0; j < items.length; j++) items[j].index = j;
			itemSelected = index + 1;
			reloadItems();
			editItem(itemSelected);
		}

		function renderCardHeader(item) {
			var icon = fieldIcons[item.ftype] || "🔹";
			var typeName = getNameByIdFromType(item.ftype);
			return '<div class="cfte-field-toolbar">' +
				'<div class="cfte-field-meta">' +
					'<span class="cfte-drag-handle" title="Drag to reorder">⠿</span>' +
					'<span class="cfte-type-pill">' + icon + ' ' + htmlEncode(typeName) + '</span>' +
					'<span class="cfte-tag-pill">&lt;%' + htmlEncode(item.name) + '%&gt;</span>' +
				'</div>' +
				'<div class="cfte-field-actions">' +
					'<button type="button" class="cfte-action-btn duplicate" title="Duplicate field">⧉</button>' +
					'<button type="button" class="cfte-action-btn remove" title="Delete field">🗑️</button>' +
				'</div>' +
			'</div>';
		}

		function reloadItems() {
			var $fl = $("#fieldlist" + opt.identifier);
			var $fh = $("#formheader" + opt.identifier);

			for (var i = 0; i < showSettings.formlayoutList.length; i++) {
				$fl.removeClass(showSettings.formlayoutList[i].id);
			}
			$fl.addClass(theForm.formlayout);
			$fh.html(theForm.display());
			$fl.html("");

			if (parseInt(itemSelected, 10) === -1) {
				$(".fform").addClass("ui-selected");
			} else {
				$(".fform").removeClass("ui-selected");
			}

			if (items.length === 0) {
				$fl.html('<div class="cfte-empty-canvas"><span class="cfte-empty-canvas-icon">📥</span><strong>Your form has no fields yet</strong><div class="cfte-empty-canvas-sub">Drag a field from the left panel and drop it here, or click any field to add it.</div></div>');
			} else {
				for (var j = 0; j < items.length; j++) {
					items[j].index = j;
					$fl.append(items[j].display());
					if (j == itemSelected) {
						$("#field" + opt.identifier + "-" + j).addClass("ui-selected");
					}
				}
			}

			$("#saveForm").css("display", "none");

			/* Bind events once outside the loop */
			$fl.find(".fields").off("click mouseover mouseout")
				.on("mouseover", function() { $(this).addClass("ui-over"); })
				.on("mouseout", function() { $(this).removeClass("ui-over"); })
				.on("click", function() {
					var idx = $(this).attr("id").replace("field" + opt.identifier + "-", "");
					$(this).siblings().removeClass("ui-selected");
					$(this).addClass("ui-selected");
					$(".fform").removeClass("ui-selected");
					editItem(idx);
				});

			$fl.find(".fields .remove").off("click").on("click", function(e) {
				e.stopPropagation();
				var idx = $(this).closest(".fields").attr("id").replace("field" + opt.identifier + "-", "");
				removeItem(idx);
			});

			$fl.find(".fields .duplicate").off("click").on("click", function(e) {
				e.stopPropagation();
				var idx = $(this).closest(".fields").attr("id").replace("field" + opt.identifier + "-", "");
				duplicateItem(idx);
			});

			$fh.find(".fform").off("click mouseover mouseout")
				.on("mouseover", function() { $(this).addClass("ui-over"); })
				.on("mouseout", function() { $(this).removeClass("ui-over"); })
				.on("click", function() {
					$('#tabs').tabs("option", "active", 2);
					editForm();
					$fl.find(".fields").removeClass("ui-selected");
					$(this).addClass("ui-selected");
				});

			ffunct.saveData("form_structure");

			/* Sync Customer Email dropdown in Step 3 */
			var emailOpts = "";
			for (var k = 0; k < items.length; k++) {
				if (items[k].ftype == "femail") {
					emailOpts += '<option value="' + htmlEncode(items[k].name) + '" ' + ((items[k].name == $('#cu_user_email_field').attr("def")) ? "selected" : "") + '>' + htmlEncode(items[k].title) + '</option>';
				}
			}
			$('#cu_user_email_field').html(emailOpts);

			/* Sync optional payment fields if present */
			if (($('#request_cost').length > 0) && ($('#request_cost').is('select'))) {
				var costStr = "";
				for (var c = 0; c < items.length; c++) {
					costStr += '<option value="' + htmlEncode(items[c].name) + '" ' + ((items[c].name == $('#request_cost').attr("def")) ? "selected" : "") + '>' + htmlEncode(items[c].name) + '(' + htmlEncode(items[c].title) + ')</option>';
				}
				$('#request_cost').html(costStr);
			}
			if ($('#paypal_price_field').length > 0) {
				var priceStr = '<option value="" ' + (('' == $('#paypal_price_field').attr("def")) ? "selected" : "") + '> ---- No ---- </option>';
				for (var p = 0; p < items.length; p++) {
					priceStr += '<option value="' + htmlEncode(items[p].name) + '" ' + ((items[p].name == $('#paypal_price_field').attr("def")) ? "selected" : "") + '>' + htmlEncode(items[p].title) + '</option>';
				}
				$('#paypal_price_field').html(priceStr);
			}
		}

		function showHideDep() {
			function inArray(needle, haystack) {
				for (var i = 0; i < haystack.length; i++) {
					if (haystack[i] == needle) return true;
				}
				return false;
			}
			function removeFromArray(needle, haystack) {
				for (var i = 0; i < haystack.length; i++) {
					if (haystack[i] == needle) {
						haystack.splice(i, 1);
						i--;
					}
				}
				return haystack;
			}
			var used = [];
			var hideArray = [];
			$(".depItem").each(function() {
				var item = $(this);
				try {
					if ((item.parents("#fieldlist" + opt.identifier).length == 1) && item.attr("dep") && item.attr("dep") != "") {
						var d = item.attr("dep").split(",");
						for (var i = 0; i < d.length; i++) {
							if (d[i] != "") d[i] = d[i] + opt.identifier;
							if (d[i] != "" && !inArray(d[i], used)) {
								try {
									if ((item.is(':checked') || item.is(':selected')) && (!inArray(((item.hasClass("field")) ? item.attr("id") : item.parents(".field").attr("id")), hideArray))) {
										$("#" + d[i]).parents(".fields").css("display", "");
										$("#" + d[i]).parents(".fields").find(".field").each(function() {
											if (!$(this).hasClass("ignorepb")) $(this).removeClass("ignore");
										});
										used[used.length] = d[i];
										removeFromArray(d[i], hideArray);
									} else {
										$("#" + d[i]).parents(".fields").css("display", "none");
										$("#" + d[i]).parents(".fields").find(".field").each(function() {
											$(this).addClass("ignore");
										});
										hideArray[hideArray.length] = d[i];
									}
								} catch (e) {}
							}
						}
					}
				} catch (e) {}
			});
		}

		function reloadItemsPublic() {
			for (var i = 0; i < showSettings.formlayoutList.length; i++) {
				$("#fieldlist" + opt.identifier).removeClass(showSettings.formlayoutList[i].id);
			}
			$("#fieldlist" + opt.identifier).html("").addClass(theForm.formlayout);
			$("#formheader" + opt.identifier).html(theForm.show());
			var page = 0;
			$("#fieldlist" + opt.identifier).append('<div class="pb' + page + ' pbreak" page="' + page + '"></div>');
			var itemsDates = [];
			for (var i = 0; i < items.length; i++) {
				items[i].index = i;
				if (items[i].ftype == "fPageBreak") {
					page++;
					$("#fieldlist" + opt.identifier).append('<div class="pb' + page + ' pbreak" page="' + page + '"></div>');
				} else {
					$("#fieldlist" + opt.identifier + " .pb" + page).append(items[i].show());
					if (items[i].predefinedClick) {
						var cl = $("#fieldlist" + opt.identifier + " .pb" + page).find("#" + items[i].name).attr("class") + " predefinedClick";
						$("#fieldlist" + opt.identifier + " .pb" + page).find("#" + items[i].name).attr("class", cl);
						$("#fieldlist" + opt.identifier + " .pb" + page).find("#" + items[i].name).attr("predefined", items[i].predefined);
					}
					if (items[i].userhelpTooltip) {
						var uh = $("#fieldlist" + opt.identifier + " .pb" + page).find("#" + items[i].name).parents(".fields");
						uh.find(".uh").css("display", "none");
						if (uh.find(".uh").text() != "") uh.attr("uh", uh.find(".uh").text());
					}
				}
				if (items[i].ftype == "fdate") itemsDates.push(items[i]);
			}

			if (page > 0) {
				$("#fieldlist" + opt.identifier + " .pb" + page).addClass("pbEnd");
				$("#fieldlist" + opt.identifier + " .pbreak").find(".field").addClass("ignore").addClass("ignorepb");
				$("#fieldlist" + opt.identifier + " .pb0").find(".field").removeClass("ignore").removeClass("ignorepb");
				$("#fieldlist" + opt.identifier + " .pbreak").each(function(index) {
					var code = $(this).html();
					var bSubmit = '';
					if (index == page) {
						if ($("#cpcaptchalayer" + opt.identifier).html()) {
							code += '<div class="fields cpfieldcaptcha" id="fieldcaptcha' + opt.identifier + '">' + $("#cpcaptchalayer" + opt.identifier).html() + '</div>';
							$("#cpcaptchalayer" + opt.identifier).html("");
						}
						if ($("#cp_subbtn" + opt.identifier).html()) {
							bSubmit = '<button type="button" class="pbSubmit">' + $("#cp_subbtn" + opt.identifier).html() + '</button>';
						}
					}
					$(this).html('<fieldset><legend>' + opt.messages.page + ' ' + (index + 1) + ' ' + opt.messages.of + ' ' + (page + 1) + '</legend>' + code + '<div class="pbPrevious">' + opt.messages.previous + '</div><div class="pbNext">' + opt.messages.next + '</div>' + bSubmit + '<div class="clearer"></div></fieldset>');
				});
				$(".pbPrevious,.pbNext").off("click").on("click", function() {
					if ($(this).parents("form").valid()) {
						var p = parseInt($(this).parents(".pbreak").attr("page"), 10);
						($(this).hasClass("pbPrevious") ? p-- : p++);
						$("#fieldlist" + opt.identifier + " .pbreak").css("display", "none");
						$("#fieldlist" + opt.identifier + " .pbreak").find(".field").addClass("ignore").addClass("ignorepb");
						$("#fieldlist" + opt.identifier + " .pb" + p).css("display", "block");
						$("#fieldlist" + opt.identifier + " .pb" + p).find(".field").removeClass("ignore").removeClass("ignorepb");
						showHideDep();
					}
					return false;
				});
			} else {
				if ($("#cpcaptchalayer" + opt.identifier).html()) {
					$("#fieldlist" + opt.identifier + " .pb" + page).append('<div class="fields cpfieldcaptcha" id="fieldcaptcha' + opt.identifier + '">' + $("#cpcaptchalayer" + opt.identifier).html() + '</div>');
					$("#cpcaptchalayer" + opt.identifier).html("");
				}
				if ($("#cp_subbtn" + opt.identifier).html()) {
					$("#fieldlist" + opt.identifier + " .pb" + page).append('<button type="button" class="pbSubmit">' + $("#cp_subbtn" + opt.identifier).html() + '</button>');
				}
			}

			$("#fieldlist" + opt.identifier + " .pbSubmit").off("click").on("click", function() {
				$(this).parents("#fieldlist" + opt.identifier).parents("form").submit();
			});
			$("#fieldlist" + opt.identifier + " .predefinedClick").off("click blur")
				.on("click", function() {
					if ($(this).attr("predefined") == $(this).val()) $(this).val("");
				})
				.on("blur", function() {
					if ($(this).val() == "") $(this).val($(this).attr("predefined"));
				});

			if (items.length > 0) {
				for (var k = 0; k < itemsDates.length; k++) {
					var $dp = $("#" + itemsDates[k].name);
					if (itemsDates[k].showDropdown) {
						$dp.datepicker({ changeMonth: true, changeYear: true, yearRange: itemsDates[k].dropdownRange, dateFormat: itemsDates[k].dformat.replace(/yyyy/g, "yy") });
					} else {
						$dp.datepicker({ dateFormat: itemsDates[k].dformat.replace(/yyyy/g, "yy") });
					}
					$dp.datepicker("option", "minDate", itemsDates[k].minDate);
					$dp.datepicker("option", "maxDate", itemsDates[k].maxDate);
					$dp.datepicker("option", "defaultDate", itemsDates[k].defaultDate);
				}
				showHideDep();

				$.validator.addMethod("dateddmmyyyy", function(value, element) {
					return this.optional(element) || /^(?:[1-9]|0[1-9]|1[0-9]|2[0-9]|3[0-1])[\/\-](?:[1-9]|0[1-9]|1[0-2])[\/\-]\d{4}$/.test(value);
				});
				$.validator.addMethod("datemmddyyyy", function(value, element) {
					return this.optional(element) || /^(?:[1-9]|0[1-9]|1[0-2])[\/\-](?:[1-9]|0[1-9]|1[0-9]|2[0-9]|3[0-1])[\/\-]\d{4}$/.test(value);
				});

				$(".depItemSel,.depItem").off("change").on("change", function() { showHideDep(); });
				try {
					$("#fbuilder" + opt.identifier).tooltip({
						show: false,
						hide: false,
						tooltipClass: "uh-tooltip",
						position: { my: "left top", at: "left bottom", collision: "none" },
						items: "[uh]",
						content: function() { return $(this).attr("uh"); }
					});
				} catch (e) {}
			}
			for (var m = 0; m < items.length; m++) items[m].after_show();
		}

		var showSettings = {
			sizeList: [{id:"small",name:"Small"}, {id:"medium",name:"Medium"}, {id:"large",name:"Large"}],
			layoutList: [{id:"one_column",name:"One Column"}, {id:"two_column",name:"Two Column"}, {id:"three_column",name:"Three Column"}, {id:"side_by_side",name:"Side by Side"}],
			formlayoutList: [{id:"top_aligned",name:"Top Aligned"}, {id:"left_aligned",name:"Left Aligned"}, {id:"right_aligned",name:"Right Aligned"}],
			showTitle: function(f, v) {
				var icon = fieldIcons[f] || "🔹";
				var str = '<div class="cfte-setting-group"><label>Field Label</label><textarea class="large" rows="2" name="sTitle" id="sTitle">' + htmlEncode(v) + '</textarea></div>';
				if (v == "Page Break") str = "";
				return '<div class="cfte-setting-badge">' + icon + ' Field Type: ' + htmlEncode(getNameByIdFromType(f)) + '</div>' + str;
			},
			showName: function(v1, v2) {
				return '<div class="cfte-setting-group"><label>Short label (optional) <a class="helpfbuilder cfte-help-link" text="The short label is used as the column title when exporting form data to CSV files. If empty, the field label is used.">?</a><div class="cfte-help-box">The short label is used as the column header when exporting submissions to CSV. If left blank, the main Field Label is used.</div></label><input type="text" class="large" name="sShortlabel" id="sShortlabel" value="' + htmlEncode(v2) + '" /></div>' +
					'<div class="cfte-setting-group"><label>Field tag for email message:</label><input type="text" readonly="readonly" class="large cfte-readonly-tag" name="sNametag" id="sNametag" onclick="this.select();" value="&lt;%' + htmlEncode(v1) + '%&gt;" />' +
					'<input style="display:none" readonly="readonly" class="large" name="sName" id="sName" value="' + htmlEncode(v1) + '" /></div>';
			},
			showPredefined: function(v, c) {
				return '<div class="cfte-setting-group"><label>Predefined Value / Placeholder</label><textarea class="large" rows="2" name="sPredefined" id="sPredefined">' + htmlEncode(v) + '</textarea>' +
					'<label class="cfte-checkbox-row"><input type="checkbox" name="sPredefinedClick" id="sPredefinedClick" ' + ((c) ? "checked" : "") + ' value="1" /> Hide predefined value on click (act as placeholder)</label></div>';
			},
			showEqualTo: function(v, name) {
				return '<div class="cfte-setting-group"><label>Equal to <a class="helpfbuilder cfte-help-link" text="Use this to create email or password confirmation fields. Set this ONLY on the confirmation field.">?</a><div class="cfte-help-box">Use this to require matching values (e.g., Confirm Email). Configure this setting on the second confirmation field, not the original field.</div></label><select class="equalTo" name="sEqualTo" id="sEqualTo" dvalue="' + htmlEncode(v) + '" dname="' + htmlEncode(name) + '"></select></div>';
			},
			showRequired: function(v) {
				return '<div class="cfte-setting-group"><label class="cfte-checkbox-row"><input type="checkbox" name="sRequired" id="sRequired" ' + ((v) ? "checked" : "") + ' /> <strong>Required field</strong> (user must fill this out)</label></div>';
			},
			showSize: function(v) {
				var str = "";
				for (var i = 0; i < this.sizeList.length; i++) {
					str += '<option value="' + this.sizeList[i].id + '" ' + ((this.sizeList[i].id == v) ? "selected" : "") + '>' + this.sizeList[i].name + '</option>';
				}
				return '<div class="cfte-setting-group"><label>Field Size</label><select name="sSize" id="sSize">' + str + '</select></div>';
			},
			showLayout: function(v) {
				var str = "";
				for (var i = 0; i < this.layoutList.length; i++) {
					str += '<option value="' + this.layoutList[i].id + '" ' + ((this.layoutList[i].id == v) ? "selected" : "") + '>' + this.layoutList[i].name + '</option>';
				}
				return '<div class="cfte-setting-group"><label>Field Layout</label><select name="sLayout" id="sLayout">' + str + '</select></div>';
			},
			showUserhelp: function(v, c) {
				return '<div class="cfte-setting-group"><label>Instructions for User</label><textarea class="large" rows="2" name="sUserhelp" id="sUserhelp">' + htmlEncode(v) + '</textarea>' +
					'<label class="cfte-checkbox-row"><input type="checkbox" name="sUserhelpTooltip" id="sUserhelpTooltip" ' + ((c) ? "checked" : "") + ' value="1" /> Show as floating tooltip on hover</label></div>';
			},
			showCsslayout: function(v) {
				return '<div class="cfte-setting-group"><label>Additional CSS Class</label><input type="text" class="large" name="sCsslayout" id="sCsslayout" value="' + htmlEncode(v) + '" /></div>';
			}
		};

		var fform = function() {};
		$.extend(fform.prototype, {
			title: "Untitled Form",
			description: "This is my form. Please fill it out. It's awesome!",
			formlayout: "top_aligned",
			display: function() {
				return '<div class="fform" id="field"><span class="cfte-header-badge">✎ Header Settings</span>' +
					(this.title != '' ? '<h1>' + htmlEncode(this.title) + '</h1>' : '<h1>(No Form Title)</h1>') +
					(this.description != '' ? '<span>' + htmlEncode(this.description) + '</span>' : '') +
					'</div>';
			},
			show: function() {
				var tmpstr = '';
				if (this.title != '') tmpstr += '<h1>' + htmlEncode(this.title) + '</h1>';
				if (this.description != '') tmpstr += '<span>' + htmlEncode(this.description) + '</span>';
				return '<div class="fform" id="field">' + tmpstr + '</div>';
			},
			showAllSettings: function() {
				var str = "";
				for (var i = 0; i < showSettings.formlayoutList.length; i++) {
					str += '<option value="' + showSettings.formlayoutList[i].id + '" ' + ((showSettings.formlayoutList[i].id == this.formlayout) ? "selected" : "") + '>' + showSettings.formlayoutList[i].name + '</option>';
				}
				return '<div class="cfte-setting-badge">📋 Form Header & Layout</div>' +
					'<div class="cfte-setting-group"><label>Form Title</label><input type="text" class="large" name="fTitle" id="fTitle" value="' + htmlEncode(this.title) + '" /></div>' +
					'<div class="cfte-setting-group"><label>Description</label><textarea class="large" rows="3" name="fDescription" id="fDescription">' + htmlEncode(this.description) + '</textarea></div>' +
					'<div class="cfte-setting-group"><label>Label Placement</label><select name="fLayout" id="fLayout">' + str + '</select></div>';
			}
		});

		var theForm = new fform();

		var ffields = function() {};
		$.extend(ffields.prototype, {
			name: "",
			shortlabel: "",
			index: -1,
			ftype: "",
			userhelp: "",
			userhelpTooltip: false,
			csslayout: "",
			init: function() {},
			after_show: function() {},
			showSpecialData: function() {
				return (typeof this.showSpecialDataInstance != 'undefined') ? this.showSpecialDataInstance() : "";
			},
			showEqualTo: function() {
				return (typeof this.equalTo != 'undefined') ? showSettings.showEqualTo(this.equalTo, this.name) : "";
			},
			showPredefined: function() {
				return (typeof this.predefined != 'undefined') ? showSettings.showPredefined(this.predefined, this.predefinedClick) : "";
			},
			showRequired: function() {
				return (typeof this.required != 'undefined') ? showSettings.showRequired(this.required) : "";
			},
			showSize: function() {
				return (typeof this.size != 'undefined') ? showSettings.showSize(this.size) : "";
			},
			showLayout: function() {
				return (typeof this.layout != 'undefined') ? showSettings.showLayout(this.layout) : "";
			},
			showRange: function() {
				return (typeof this.min != 'undefined') ? this.showRangeIntance() : "";
			},
			showFormat: function() {
				if (typeof this.dformat != 'undefined') {
					try { return this.showFormatIntance(); } catch (e) { return ""; }
				}
				return "";
			},
			showChoice: function() {
				return (typeof this.choices != 'undefined') ? this.showChoiceIntance() : "";
			},
			showUserhelp: function() {
				return (this.ftype != "fPageBreak") ? showSettings.showUserhelp(this.userhelp, this.userhelpTooltip) : "";
			},
			showCsslayout: function() {
				return (this.ftype != "fPageBreak") ? showSettings.showCsslayout(this.csslayout) : "";
			},
			showAllSettings: function() {
				return this.showTitle() + this.showName() + this.showSize() + this.showLayout() + this.showFormat() + this.showRange() + this.showRequired() + this.showSpecialData() + this.showEqualTo() + this.showPredefined() + this.showChoice() + this.showUserhelp() + this.showCsslayout();
			},
			showTitle: function() {
				return showSettings.showTitle(this.ftype, this.title);
			},
			showName: function() {
				return (this.ftype != "fPageBreak") ? showSettings.showName(this.name, this.shortlabel) : "";
			},
			display: function() { return 'Not available yet'; },
			show: function() { return 'Not available yet'; }
		});

		var ftext = function() {};
		$.extend(ftext.prototype, ffields.prototype, {
			title: "Untitled",
			ftype: "ftext",
			predefined: "",
			predefinedClick: false,
			required: false,
			size: "medium",
			minlength: "",
			maxlength: "",
			equalTo: "",
			display: function() {
				return '<div class="fields" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(this.index, 10) + '">' +
					renderCardHeader(this) +
					'<label>' + htmlEncode(this.title) + ((this.required) ? '<span class="cfte-req-star">*</span>' : '') + '</label>' +
					'<div class="dfield"><input class="field disabled ' + htmlEncode(this.size) + '" type="text" readonly value="' + htmlEncode(this.predefined) + '"/><span class="uh">' + htmlEncode(this.userhelp) + '</span></div><div class="clearer"></div></div>';
			},
			show: function() {
				return '<div class="fields ' + htmlEncode(this.csslayout) + '" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(this.index, 10) + '"><label>' + htmlEncode(this.title) + ((this.required) ? '<span class="r">*</span>' : '') + '</label><div class="dfield"><input id="' + htmlEncode(this.name) + '" name="' + htmlEncode(this.name) + '" ' + ((this.minlength != "") ? ' minlength="' + parseInt(this.minlength, 10) + '"' : '') + ' ' + ((this.maxlength != "") ? ' maxlength="' + parseInt(this.maxlength, 10) + '"' : '') + ' ' + ((this.equalTo != "") ? 'equalTo="#' + htmlEncode(this.equalTo + opt.identifier) + '"' : '') + ' class="field ' + htmlEncode(this.size) + ((this.required) ? ' required' : '') + '" type="text" value="' + htmlEncode(this.predefined) + '"/><span class="uh">' + htmlEncode(this.userhelp) + '</span></div><div class="clearer"></div></div>';
			},
			showSpecialDataInstance: function() {
				return '<div class="cfte-two-col cfte-setting-group"><div><label>Min length (chars)</label><input type="number" name="sMinlength" id="sMinlength" value="' + htmlEncode(this.minlength) + '"></div><div><label>Max length (chars)</label><input type="number" name="sMaxlength" id="sMaxlength" value="' + htmlEncode(this.maxlength) + '"></div></div>';
			}
		});

		var facceptance = function() {};
		$.extend(facceptance.prototype, ffields.prototype, {
			title: "Accept terms and conditions",
			ftype: "facceptance",
			value: "I accept",
			required: true,
			url: "",
			message: "",
			display: function() {
				return '<div class="fields" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(this.index, 10) + '">' +
					renderCardHeader(this) +
					'<div class="dfield"><label class="cfte-acceptance-label"><input class="field cfte-acceptance-checkbox" disabled="true" type="checkbox" /> <span>' + htmlEncode(this.title) + ((this.required) ? '<span class="cfte-req-star">*</span>' : '') + '</span></label><span class="uh">' + htmlEncode(this.userhelp) + '</span></div><div class="clearer"></div></div>';
			},
			show: function() {
				var me = this, dlg = '', label = htmlEncode(me.title);
				if (!/^\s*$/.test(me.url)) {
					label = '<a href="' + htmlEncode($.trim(me.url)) + '" target="_blank">' + label + '</a>';
				} else if (!/^\s*$/.test(me.message)) {
					label = '<a href="javascript:void(0);" class="cff-open-dlg">' + label + '</a>';
					dlg += '<div class="cff-dialog hide"><span class="cff-close-dlg"></span><div class="cff-dialog-content">' + htmlEncode(me.message) + '</div></div>';
				}
				return '<div class="fields ' + htmlEncode(me.csslayout) + ' cff-checkbox-field" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(me.index, 10) + '"><div class="dfield">' +
					'<div class="one_column"><label><input name="' + htmlEncode(me.name) + '" id="' + htmlEncode(me.name) + '" class="field ' + ((this.required) ? " required" : "") + '" value="' + htmlEncode(me.value) + '" vt="' + htmlEncode((/^\s*$/.test(me.value)) ? me.title : me.value) + '" type="checkbox" /> <span>' +
					label + ((me.required) ? '<span class="r">*</span>' : '') +
					'</span></label></div>' + dlg + '</div><div class="clearer"></div></div>';
			},
			after_show: function() {
				$(document).off('click.cfteDlgOpen').on('click.cfteDlgOpen', '.cff-open-dlg', function() {
					var dlg = $(this).closest('.fields').find('.cff-dialog'), w = dlg.data('width'), h = dlg.data('height');
					dlg.removeClass('hide');
					if ('undefined' == typeof w) w = Math.min($(this).closest('form').width(), $(window).width(), dlg.width());
					if ('undefined' == typeof h) h = Math.min($(this).closest('form').height(), $(window).height(), dlg.height());
					dlg.data('width', w);
					dlg.data('height', h);
					dlg.css({'width': w + 'px', 'height': h + 'px', 'margin-top': (-1 * h / 2) + 'px', 'margin-left': (-1 * w / 2) + 'px'});
				});
				$(document).off('click.cfteDlgClose').on('click.cfteDlgClose', '.cff-close-dlg', function() {
					$(this).closest('.cff-dialog').addClass('hide');
				});
			},
			showSpecialDataInstance: function() {
				return '<div class="cfte-setting-group"><label>Submitted Value</label><input class="large" type="text" name="sValue" id="sValue" value="' + htmlEncode(this.value) + '"></div>' +
					'<div class="cfte-setting-group"><label>URL to Consent / Terms page (optional)</label><input class="large" type="text" name="sURL" id="sURL" value="' + htmlEncode(this.url) + '"></div>' +
					'<div class="cfte-setting-group"><label>- OR - Dialog Consent Text</label><textarea class="large" name="sMessage" id="sMessage" rows="4">' + htmlEncode(this.message) + '</textarea></div>';
			}
		});

		var femail = function() {};
		$.extend(femail.prototype, ffields.prototype, {
			title: "Email",
			ftype: "femail",
			predefined: "",
			predefinedClick: false,
			required: false,
			size: "medium",
			equalTo: "",
			display: function() {
				return '<div class="fields" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(this.index, 10) + '">' +
					renderCardHeader(this) +
					'<label>' + htmlEncode(this.title) + ((this.required) ? '<span class="cfte-req-star">*</span>' : '') + '</label>' +
					'<div class="dfield"><input class="field disabled ' + htmlEncode(this.size) + '" type="email" readonly value="' + htmlEncode(this.predefined) + '"/><span class="uh">' + htmlEncode(this.userhelp) + '</span></div><div class="clearer"></div></div>';
			},
			show: function() {
				return '<div class="fields ' + htmlEncode(this.csslayout) + '" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(this.index, 10) + '"><label>' + htmlEncode(this.title) + ((this.required) ? '<span class="r">*</span>' : '') + '</label><div class="dfield"><input id="' + htmlEncode(this.name) + '" name="' + htmlEncode(this.name) + '" ' + ((this.equalTo != "") ? 'equalTo="#' + htmlEncode(this.equalTo + opt.identifier) + '"' : '') + ' class="field email ' + htmlEncode(this.size) + ((this.required) ? ' required' : '') + '" type="email" value="' + htmlEncode(this.predefined) + '"/><span class="uh">' + htmlEncode(this.userhelp) + '</span></div><div class="clearer"></div></div>';
			},
			showSpecialDataInstance: function() { return ""; }
		});

		var ftextarea = function() {};
		$.extend(ftextarea.prototype, ffields.prototype, {
			title: "Untitled",
			ftype: "ftextarea",
			predefined: "",
			predefinedClick: false,
			required: false,
			size: "medium",
			minlength: "",
			maxlength: "",
			display: function() {
				return '<div class="fields" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(this.index, 10) + '">' +
					renderCardHeader(this) +
					'<label>' + htmlEncode(this.title) + ((this.required) ? '<span class="cfte-req-star">*</span>' : '') + '</label>' +
					'<div class="dfield"><textarea class="field disabled ' + htmlEncode(this.size) + '" rows="3" readonly>' + htmlEncode(this.predefined) + '</textarea><span class="uh">' + htmlEncode(this.userhelp) + '</span></div><div class="clearer"></div></div>';
			},
			show: function() {
				return '<div class="fields ' + htmlEncode(this.csslayout) + '" id="field' + htmlEncode(opt.identifier) + '-' + parseInt(this.index, 10) + '"><label>' + htmlEncode(this.title) + ((this.required) ? '<span class="r">*</span>' : '') + '</label><div class="dfield"><textarea id="' + htmlEncode(this.name) + '" name="' + htmlEncode(this.name) + '" ' + ((this.minlength != "") ? ' minlength="' + parseInt(this.minlength, 10) + '"' : '') + ' ' + ((this.maxlength != "") ? ' maxlength="' + parseInt(this.maxlength, 10) + '"' : '') + ' class="field ' + htmlEncode(this.size) + ((this.required) ? ' required' : '') + '">' + htmlEncode(this.predefined) + '</textarea><span class="uh">' + htmlEncode(this.userhelp) + '</span></div><div class="clearer"></div></div>';
			},
			showSpecialDataInstance: function() {
				return '<div class="cfte-two-col cfte-setting-group"><div><label>Min length (chars)</label><input type="number" name="sMinlength" id="sMinlength" value="' + htmlEncode(this.minlength) + '"></div><div><label>Max length (chars)</label><input type="number" name="sMaxlength" id="sMaxlength" value="' + htmlEncode(this.maxlength) + '"></div></div>';
			}
		});

		/* Stub classes for Pro field types so existing saved structures never throw errors */
		function createProStub(ftype, title) {
			var Fn = function() {};
			$.extend(Fn.prototype, ffields.prototype, {
				title: title || "Untitled",
				ftype: ftype,
				display: function() {
					return '<div class="fields" id="field' + opt.identifier + '-' + this.index + '">' + renderCardHeader(this) + 'Not available in free version<div class="clearer"></div></div>';
				},
				show: function() {
					return '<div class="fields ' + htmlEncode(this.csslayout) + '" id="field' + opt.identifier + '-' + this.index + '">Not available in free version<div class="clearer"></div></div>';
				}
			});
			return Fn;
		}

		var typeRegistry = {
			ftext: ftext,
			femail: femail,
			ftextarea: ftextarea,
			facceptance: facceptance,
			fpassword: createProStub("fpassword", "Password"),
			fnumber: createProStub("fnumber", "Number"),
			fdate: createProStub("fdate", "Date"),
			ffile: createProStub("ffile", "Upload File"),
			fSectionBreak: createProStub("fSectionBreak", "Section Break"),
			fPageBreak: createProStub("fPageBreak", "Page Break"),
			fPhone: createProStub("fPhone", "Phone"),
			fCommentArea: createProStub("fCommentArea", "Comments"),
			fcheck: createProStub("fcheck", "Checkboxes"),
			fradio: createProStub("fradio", "Radio Buttons"),
			fdropdown: createProStub("fdropdown", "Dropdown")
		};

		function createFieldInstance(id) {
			var Ctor = typeRegistry[id];
			if (!Ctor) return null;
			var instance = new Ctor();
			/* Copy inherited prototype attributes directly onto the instance as own properties */
			for (var key in instance) {
				if (typeof instance[key] !== "function") {
					instance[key] = Array.isArray(instance[key]) ? instance[key].slice(0) : instance[key];
				}
			}
			return instance;
		}

		/* Sortable, Draggable & Positional Droppable */
		if (!opt.pub) {
			$("#fieldlist" + opt.identifier).sortable({
				items: "> .fields",
				placeholder: "cfte-sortable-placeholder",
				opacity: 0.9,
				tolerance: "pointer",
				cursor: "grabbing",
				start: function(event, ui) {
					ui.item.data('start_pos', ui.item.index());
				},
				stop: function(event, ui) {
					var end_pos = parseInt(ui.item.index(), 10);
					var start_pos = parseInt(ui.item.data('start_pos'), 10);
					if (isNaN(start_pos) || isNaN(end_pos) || start_pos === end_pos) return;
					var moved = items.splice(start_pos, 1)[0];
					items.splice(end_pos, 0, moved);
					itemSelected = end_pos;
					reloadItems();
				}
			});

			$('#tabs').tabs({
				activate: function(event, ui) {
					var activeTab = $(this).tabs("option", "active");
					if (activeTab != 1) {
						$(".fields").removeClass("ui-selected");
						itemSelected = -2;
						if (activeTab == 2) {
							$(".fform").addClass("ui-selected");
							editForm();
						} else {
							$(".fform").removeClass("ui-selected");
						}
					} else {
						$(".fform").removeClass("ui-selected");
						if (itemSelected < 0) {
							$('#tabs-2').html('<div class="cfte-empty-canvas cfte-empty-settings"><span class="cfte-empty-canvas-icon">👈</span><strong>No Field Selected</strong><div class="cfte-empty-canvas-sub">Click any field card on the canvas to configure its label, size, and validation rules.</div></div>');
						}
					}
				}
			});

			/* Compute live insertion index when dragging a palette item over #fbuilder */
			function computeDropIndex(pageY) {
				var $cards = $("#fieldlist" + opt.identifier + " > .fields");
				var idx = $cards.length;
				$cards.each(function(i) {
					var $c = $(this);
					var mid = $c.offset().top + ($c.outerHeight() / 2);
					if (pageY < mid) {
						idx = i;
						return false;
					}
				});
				return idx;
			}

			/* Configure Palette Drag & Drop (runs after cp-admin-int.inc.php inline scripts) */
			setTimeout(function() {
				var $canvas = $("#fbuilder" + opt.identifier);
				var $fl = $("#fieldlist" + opt.identifier);

				$(".itemForm").off("click").on("click", function() {
					ffunct.addItem($(this).attr("id"));
				});

				$(".itemForm").draggable({
					revert: "invalid",
					helper: function() {
						var $el = $(this);
						return $('<div class="cfte-drag-helper">' + $el.find('.cfte-field-label-wrap').html() + '</div>');
					},
					cursor: "grabbing",
					appendTo: "body",
					zIndex: 9999,
					drag: function(event) {
						var offset = $canvas.offset();
						if (!offset) return;
						var inCanvas = event.pageX >= offset.left &&
							event.pageX <= offset.left + $canvas.outerWidth() &&
							event.pageY >= offset.top &&
							event.pageY <= offset.top + $canvas.outerHeight();

						$fl.find(".cfte-drop-indicator").remove();
						if (inCanvas) {
							$canvas.addClass("cfte-canvas-dragover");
							pendingDropIndex = computeDropIndex(event.pageY);
							var $ind = $('<div class="cfte-drop-indicator">+ Drop field here</div>');
							var $cards = $fl.children(".fields");
							if ($cards.length === 0 || pendingDropIndex >= $cards.length) {
								$fl.append($ind);
							} else {
								$cards.eq(pendingDropIndex).before($ind);
							}
						} else {
							$canvas.removeClass("cfte-canvas-dragover");
							pendingDropIndex = null;
						}
					},
					stop: function() {
						$canvas.removeClass("cfte-canvas-dragover");
						$fl.find(".cfte-drop-indicator").remove();
					}
				});

				$canvas.droppable({
					accept: ".itemForm",
					tolerance: "pointer",
					drop: function(event, ui) {
						$canvas.removeClass("cfte-canvas-dragover");
						$fl.find(".cfte-drop-indicator").remove();
						var targetIdx = (pendingDropIndex !== null) ? pendingDropIndex : computeDropIndex(event.pageY);
						pendingDropIndex = null;
						ffunct.addItem(ui.draggable.attr("id"), targetIdx);
					}
				});
			}, 0);
		}

		function loadtmp(p) {
			var d;
			try { d = $.parseJSON(p); } catch (e) { return; }
			if (d && d.length == 2) {
				items = [];
				var allowedTypes = [
					"ftext", "fnumber", "femail", "fdate", "ftextarea", "fcheck",
					"fradio", "fdropdown", "ffile", "fpassword", "fPhone",
					"fCommentArea", "fSectionBreak", "fPageBreak", "facceptance"
				];
				for (var i = 0; i < d[0].length; i++) {
					if (allowedTypes.indexOf(d[0][i].ftype) !== -1) {
						var obj = createFieldInstance(d[0][i].ftype);
						if (obj) {
							obj = $.extend(obj, d[0][i]);
							obj.name = obj.name + opt.identifier;
							items.push(obj);
						}
					}
				}
				theForm = new fform();
				for (var fk in theForm) {
					if (typeof theForm[fk] !== "function") theForm[fk] = theForm[fk];
				}
				theForm = $.extend(theForm, d[1][0]);
				if (opt.pub) {
					reloadItemsPublic();
				} else {
					reloadItems();
				}
			}
		}

		var ffunct = {
			getItems: function() {
				return items;
			},
			addItem: function(id, targetIndex) {
				var obj = createFieldInstance(id);
				if (!obj) return;
				obj.init();
				var n = 0;
				for (var i = 0; i < items.length; i++) {
					var n1 = parseInt(String(items[i].name).replace(/fieldname/g, ""), 10);
					if (!isNaN(n1) && n1 > n) n = n1;
				}
				$.extend(obj, { name: "fieldname" + (n + 1) });
				if (typeof targetIndex === "number" && targetIndex >= 0 && targetIndex <= items.length) {
					items.splice(targetIndex, 0, obj);
					itemSelected = targetIndex;
				} else {
					items.push(obj);
					itemSelected = items.length - 1;
				}
				reloadItems();
				editItem(itemSelected);
			},
			saveData: function(f) {
				if (f != "") {
					$("#" + f).val("[" + $.stringifyXX(items, false) + ",[" + $.stringifyXX(theForm, false) + "]]");
				} else {
					$.ajax({
						type: "POST",
						url: "process.php?act=save",
						data: "items=" + $.stringifyXX(items, true) + "&theForm=" + $.stringifyXX(theForm, true),
						dataType: "json",
						success: function() {
							alert("The form has been saved!");
						}
					});
				}
			},
			loadData: function(f) {
				if (f != "") {
					loadtmp($("#" + f).val());
				} else {
					$.ajax({
						async: false,
						url: "process.php?act=load",
						success: function(result) {
							loadtmp(result.toString());
						}
					});
				}
			},
			removeItem: removeItem,
			editItem: editItem
		};

		this.fBuild = ffunct;
		return this;
	};

	var fcount = 1;
	var fnum = "_" + fcount;
	while (10 > fcount || eval("typeof cp_contactformtoemail_fbuilder_config" + fnum + " != 'undefined'")) {
		try {
			var cp_contactformtoemail_fbuilder_config = eval("cp_contactformtoemail_fbuilder_config" + fnum);
			var f = $("#fbuilder" + fnum).CFTEfbuilder($.parseJSON(cp_contactformtoemail_fbuilder_config.obj));
			f.fBuild.loadData("form_structure" + fnum);
			$("#cp_contactformtoemail_pform" + fnum).validate({
				ignore: ".ignore",
				errorElement: "div",
				errorPlacement: function(e, element) {
					if (element.hasClass('group')) element = element.parent();
					e.insertBefore(element);
					e.addClass('message');
					e.css('position', 'absolute');
					e.css('left', 0);
					e.css('top', element.parent().outerHeight(true));
				}
			});
			$(document).trigger('showHideDepEvent', fnum);
		} catch (e) {}
		fcount++;
		fnum = "_" + fcount;
	}
})(jQuery);
});