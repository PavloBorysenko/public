/**
 * Filter functionality for death notices and funeral homes
 *
 * BUG FIX (2024): Fixed issue where changing County would still use previous Town value in search
 * - Added townTouched flag reset when County changes
 * - Updated all functions to properly check townTouched flag before using Town value
 * - Town dropdown now properly clears when County is changed
 */
document.addEventListener("DOMContentLoaded", function () {
  let townTouched = false;
  let countyColumnIndex = null;
  let townColumnIndex = null;

  const headerCells = document.querySelectorAll(
    ".funeral-homes-table__header .funeral-homes-table__cell"
  );

  headerCells.forEach((cell, index) => {
    const text = cell.textContent.trim().toLowerCase();
    if (text.includes("county")) {
      countyColumnIndex = index;
    }
    if (text.includes("town")) {
      townColumnIndex = index;
    }
  });

  function updateEmptyState() {
    const table = document.querySelector(".funeral-homes-table");
    const pagination = document.querySelector(".facetwp-pagination-controls");
    const sortControls = document.querySelector(".is--table-sort");
    const emptyState = document.querySelector(".is--empty-state");

    if (rows.length === 0) {
      if (table) table.style.display = "none";
      if (pagination) pagination.style.display = "none";
      if (emptyState) emptyState.style.display = "";
    } else {
      if (table) table.style.display = "";
      if (pagination) pagination.style.display = "";
      if (sortControls) sortControls.style.display = "";
      if (emptyState) emptyState.style.display = "none";
    }
  }

  // Variables
  const perPageSelect = document.getElementById("per-page-select");
  // Set default value for death-notices page
  if (perPageSelect && window.location.pathname.includes("/death-notices/")) {
    perPageSelect.value = "6";
  }
  const statusSelect = document.getElementById("custom_status");
  const pubSelect = document.getElementById("custom_pub");
  const typeSelect = document.getElementById("custom_type");
  const countySelect = document.getElementById("filter-county");
  const townSelect = document.getElementById("filter-town");
  if (townSelect) {
    townSelect.addEventListener("change", function () {
      townTouched = true;
      updateResetButtons();
      updateClearFiltersButton();
    });
  }
  const fromInput = document.getElementById("filter-date-from");
  const toInput = document.getElementById("filter-date-to");
  const container = document.querySelector(".funeral-homes-table__body");
  const paginationWrapper = document.querySelector(".custom-pagination");

  // Check if this is homepage form (no table container)
  const isHomepageForm = fromInput && toInput && !container;

  // Exit early if required elements are not present
  if (!fromInput || !toInput || (!container && !isHomepageForm)) {
    return;
  }

  let allRows = container
    ? Array.from(container.querySelectorAll(".funeral-homes-table__row"))
    : [];
  let rows = allRows;
  let currentPage = parseInt(
    localStorage.getItem("dn_current_page") || "1",
    10
  );

  // Function to add reset buttons to Choices selects
  function addResetButtonsToChoices() {
    const choicesSelects = [
      { id: "filter-county", choicesInstance: "countyChoices" },
      { id: "filter-town", choicesInstance: "townChoices" },
      { id: "filter-category", choicesInstance: "categoryChoices" },
    ];

    choicesSelects.forEach(({ id, choicesInstance }) => {
      const select = document.getElementById(id);

      if (!select) {
        return;
      }

      // Create reset button
      const resetButton = document.createElement("button");
      resetButton.type = "button";
      resetButton.className = "form-user__reset-btn";
      resetButton.id = `reset_${id
        .replace("filter-", "")
        .replace("custom_", "")}`;
      resetButton.innerHTML = "×";
      resetButton.style.display = "none";
      resetButton.title = "Clear selection";

      // Add button to field container (form-user__field), not inside Choices
      const fieldContainer = select.closest(".form-user__field");
      if (fieldContainer) {
        fieldContainer.appendChild(resetButton);
      } else {
        // Fallback: add after select
        select.parentNode.insertBefore(resetButton, select.nextSibling);
      }

      // Click handler for reset button
      resetButton.addEventListener("click", function () {
        if (window[choicesInstance]) {
          try {
            window[choicesInstance].removeActiveItems();
          } catch (error) {}
        }
        select.value = "";
        this.style.display = "none";

        // If resetting county, also reset town
        if (id === "filter-county") {
          if (window.townChoices) {
            try {
              window.townChoices.removeActiveItems();
              // Clear town and disable it
              window.townChoices.clearStore();
              window.townChoices.setChoices([], "value", "label", true);
              window.townChoices.disable();
            } catch (error) {}
          }
          const townSelect = document.getElementById("filter-town");
          if (townSelect) {
            townSelect.value = "";
          }
          const townResetButton = document.getElementById("reset_town");
          if (townResetButton) {
            townResetButton.style.display = "none";
          }

          // Restore county options and clear selected value
          if (window.countyChoices && Array.isArray(window.databaseCounties)) {
            const countyOptions = window.databaseCounties.map((entry) => ({
              value: entry.county,
              label: entry.county,
            }));
            window.countyChoices.setChoices(
              countyOptions,
              "value",
              "label",
              true
            );
            // Clear selected value
            window.countyChoices.removeActiveItems();
            select.value = "";
          }
        }

        // If resetting category, restore options
        if (id === "filter-category") {
          if (
            window.categoryChoices &&
            Array.isArray(window.databaseCategories)
          ) {
            const categoryOptions = window.databaseCategories.map((cat) => ({
              value: cat,
              label: cat,
            }));
            window.categoryChoices.setChoices(
              categoryOptions,
              "value",
              "label",
              true
            );
            // Clear selected value
            window.categoryChoices.removeActiveItems();
            select.value = "";
          }
        }

        updateClearFiltersButton();
        updateResetButtons();
      });

      // Show/hide button when value changes
      select.addEventListener("change", function () {
        const choicesInst = window[choicesInstance];
        if (choicesInst) {
          const selectedValue = choicesInst.getValue(true);

          if (selectedValue && selectedValue.trim()) {
            resetButton.style.display = "flex";
          } else {
            resetButton.style.display = "none";
          }
        } else {
          if (this.value && this.value.trim()) {
            resetButton.style.display = "flex";
          } else {
            resetButton.style.display = "none";
          }
        }
        updateClearFiltersButton();
      });

      // Check initial value
      const choicesInst = window[choicesInstance];

      if (choicesInst) {
        const selectedValue = choicesInst.getValue(true);

        if (selectedValue && selectedValue.trim()) {
          resetButton.style.display = "flex";
        }
      } else if (select.value && select.value.trim()) {
        resetButton.style.display = "flex";
      }
    });
  }

  // Populate County
  function populateCountySelect() {
    if (
      !countySelect ||
      !window.databaseCounties ||
      !Array.isArray(window.databaseCounties)
    )
      return;

    window.databaseCounties.forEach((entry) => {
      const option = document.createElement("option");
      option.value = entry.county;
      option.textContent = entry.county;
      countySelect.appendChild(option);
    });
  }
  populateCountySelect();

  // Initialize Choices.js
  if (perPageSelect) {
    window.choicesPerPage = new Choices(perPageSelect, {
      shouldSort: false,
      searchEnabled: false,
      itemSelectText: "",
      removeItemButton: false,
      fuseOptions: {
        threshold: 0,
        keys: ["label", "value"],
      },
      searchFields: ["label", "value"],
    });

    // Ensure Choices.js reflects the default value for death-notices
    if (window.location.pathname.includes("/death-notices/")) {
      window.choicesPerPage.setChoiceByValue("6");
    }
  }

  if (perPageSelect) {
    perPageSelect.addEventListener("change", () => {
      currentPage = 1;
      localStorage.setItem("dn_current_page", 1);
      updateVisibleRows();
    });
  }

  if (statusSelect) {
    window.statusChoices = new Choices(statusSelect, {
      shouldSort: false,
      searchEnabled: false,
      itemSelectText: "",
      fuseOptions: {
        threshold: 0,
        keys: ["label", "value"],
      },
      searchFields: ["label", "value"],
    });
  }

  if (pubSelect) {
    window.pubChoices = new Choices(pubSelect, {
      shouldSort: false,
      searchEnabled: false,
      itemSelectText: "",
      fuseOptions: {
        threshold: 0,
        keys: ["label", "value"],
      },
      searchFields: ["label", "value"],
    });
  }

  if (typeSelect) {
    window.typeChoices = new Choices(typeSelect, {
      shouldSort: false,
      searchEnabled: false,
      itemSelectText: "",
      fuseOptions: {
        threshold: 0,
        keys: ["label", "value"],
      },
      searchFields: ["label", "value"],
    });
  }

  if (countySelect) {
    window.countyChoices = new Choices(countySelect, {
      placeholder: true,
      placeholderValue: "County",
      searchPlaceholderValue: "Search",
      searchEnabled: true,
      shouldSort: true,
      itemSelectText: "",
      position: "bottom",
      fuseOptions: {
        threshold: 0,
        keys: ["label", "value"],
      },
      searchFields: ["label", "value"],
    });

    // Add event listener for county change in Choices.js
    window.countyChoices.passedElement.element.addEventListener(
      "choice",
      function (event) {
        try {
          if (
            event.detail &&
            event.detail.choice &&
            event.detail.choice.value
          ) {
            const selectedCounty = event.detail.choice.value;
            handleCountyChange(selectedCounty);
          }
        } catch (error) {
          // Error in Choices.js county event
        }
      }
    );

    // Sync autofilled values with Choices after initialization
    setTimeout(() => {
      if (countySelect.value && countySelect.value.trim()) {
        const autofilledCounty = countySelect.value.trim();

        // Check if the autofilled value exists in our database
        const countyExists =
          window.databaseCounties &&
          window.databaseCounties.some((c) => c.county === autofilledCounty);

        if (countyExists) {
          // Set the autofilled value in Choices
          window.countyChoices.setChoiceByValue(autofilledCounty);

          // Populate towns for this county
          const county = window.databaseCounties.find(
            (c) => c.county === autofilledCounty
          );

          if (county && county.towns && county.towns.length > 0) {
            const townOptions = county.towns.map((town) => ({
              value: town,
              label: town,
            }));

            if (window.townChoices) {
              window.townChoices.setChoices(
                townOptions,
                "value",
                "label",
                true
              );
              window.townChoices.enable();
              townSelect.disabled = false;

              // Check if town has autofilled value and sync it
              if (townSelect.value && townSelect.value.trim()) {
                const autofilledTown = townSelect.value.trim();

                const townExists = county.towns.some(
                  (t) => t === autofilledTown
                );

                if (townExists) {
                  window.townChoices.setChoiceByValue(autofilledTown);
                  townTouched = true;
                }
              } else {
              }
            } else {
            }
          } else {
          }

          // Update UI elements
          updateResetButtons();
          updateClearFiltersButton();
        } else {
        }
      } else {
      }
    }, 100);

    // Detect late browser autofill on county via polling (some browsers set values after load)
    (function setupCountyAutofillPolling() {
      let lastCountyValue = countySelect.value || "";
      let pollsLeft = 20; // ~6s max at 300ms interval
      const intervalId = setInterval(() => {
        const current = countySelect.value || "";
        if (current !== lastCountyValue) {
          lastCountyValue = current;
          if (current && current.trim()) {
            const exists =
              Array.isArray(window.databaseCounties) &&
              window.databaseCounties.some((c) => c.county === current);
            if (exists) {
              window.countyChoices.setChoiceByValue(current);
              const county = window.databaseCounties.find(
                (c) => c.county === current
              );
              if (county && window.townChoices) {
                const townOptions = county.towns.map((t) => ({
                  value: t,
                  label: t,
                }));
                window.townChoices.setChoices(
                  townOptions,
                  "value",
                  "label",
                  true
                );
                window.townChoices.enable();
                townSelect.disabled = false;

                // Clear native town select to prevent auto-setting
                townSelect.value = "";

                // If town was also autofilled natively, sync it (only if town wasn't manually touched)
                // Skip this during county changes to prevent unwanted auto-setting
                if (
                  !townTouched &&
                  townSelect &&
                  townSelect.value &&
                  townSelect.value.trim()
                ) {
                  const t = townSelect.value.trim();
                  if (county.towns.includes(t)) {
                    window.townChoices.setChoiceByValue(t);
                    townTouched = true;
                  }
                }
              }
              updateResetButtons();
              updateClearFiltersButton();
              clearInterval(intervalId);
              return;
            }
          }
        }
        pollsLeft -= 1;
        if (pollsLeft <= 0) clearInterval(intervalId);
      }, 300);
    })();

    // Observe Choices UI for any visual value change and sync to logic
    (function observeChoicesVisualChanges() {
      try {
        const choicesRoot = countySelect.closest(".choices");
        if (!choicesRoot) return;
        const singleList = choicesRoot.querySelector(".choices__list--single");
        if (!singleList) return;

        const syncFromDisplayedText = () => {
          const displayed = singleList.textContent.trim();
          if (!displayed || displayed === "County") return;
          const exists =
            Array.isArray(window.databaseCounties) &&
            window.databaseCounties.some((c) => c.county === displayed);
          if (!exists) return;
          if (countySelect.value !== displayed) {
            // Reflect into native select and Choices (idempotent if already set)
            window.countyChoices.setChoiceByValue(displayed);
            const county = window.databaseCounties.find(
              (c) => c.county === displayed
            );
            if (county && window.townChoices) {
              const townOptions = county.towns.map((t) => ({
                value: t,
                label: t,
              }));
              window.townChoices.setChoices(
                townOptions,
                "value",
                "label",
                true
              );
              window.townChoices.enable();
              townSelect.disabled = false;
            }
            updateResetButtons();
            updateClearFiltersButton();
          }
        };

        const mo = new MutationObserver(() => {
          syncFromDisplayedText();
        });
        mo.observe(singleList, {
          childList: true,
          subtree: true,
          characterData: true,
        });

        // Also sync on focus to catch browsers that apply autofill on focus
        countySelect.addEventListener("focus", () => {
          setTimeout(syncFromDisplayedText, 0);
        });
        const clonedSearch = choicesRoot.querySelector(
          ".choices__input--cloned"
        );
        if (clonedSearch) {
          ["input", "change", "focus"].forEach((evt) =>
            clonedSearch.addEventListener(evt, () =>
              setTimeout(syncFromDisplayedText, 0)
            )
          );
        }
      } catch (e) {
        // no-op
      }
    })();
  }

  if (townSelect) {
    window.townChoices = new Choices(townSelect, {
      placeholder: true,
      placeholderValue: "Town",
      searchPlaceholderValue: "Search",
      searchEnabled: true,
      shouldSort: true,
      itemSelectText: "",
      position: "bottom",
      fuseOptions: {
        threshold: 0,
        keys: ["label", "value"],
      },
      searchFields: ["label", "value"],
    });

    townSelect.disabled = true;
  }

  const categorySelect = document.getElementById("filter-category");

  if (categorySelect && Array.isArray(window.databaseCategories)) {
    window.categoryChoices = new Choices(categorySelect, {
      placeholder: true,
      placeholderValue: "Category",
      searchPlaceholderValue: "Search",
      searchEnabled: true,
      shouldSort: true,
      itemSelectText: "",
      position: "bottom",
      fuseOptions: {
        threshold: 0,
        keys: ["label", "value"],
      },
      searchFields: ["label", "value"],
    });

    const options = window.databaseCategories.map((cat) => ({
      value: cat,
      label: cat,
    }));

    categoryChoices.setChoices(options, "value", "label", true);

    // Add handler for category select
    categorySelect.addEventListener("change", function () {
      updateClearFiltersButton();
      updateResetButtons();
    });
  }

  // Add reset buttons for all Choices selects

  addResetButtonsToChoices();

  const today = new Date();
  const sixDaysAgo = new Date();
  sixDaysAgo.setDate(today.getDate() - 6);

  const formatDate = (date) => {
    const d = String(date.getDate()).padStart(2, "0");
    const m = String(date.getMonth() + 1).padStart(2, "0");
    const y = date.getFullYear();
    return `${d}.${m}.${y}`;
  };

  // Check if we need to disable default date setting
  const disableDefaultDates =
    fromInput.closest(".no-default-date") ||
    toInput.closest(".no-default-date");

  // Initialize Pickers
  const fromPicker = flatpickr(fromInput, {
    dateFormat: "d.m.Y",
    disableMobile: true,
    maxDate: today,
    ...(disableDefaultDates
      ? {}
      : {
          defaultDate: fromInput.value || sixDaysAgo,
        }),
    onChange: function (selectedDates) {
      if (selectedDates.length) {
        const selected = selectedDates[0];
        toPicker.set("minDate", selected);
        if (
          toPicker.selectedDates.length &&
          toPicker.selectedDates[0] < selected
        ) {
          toPicker.setDate(selected, true);
        }
      }
      updateClearFiltersButton();
    },
  });

  const toPicker = flatpickr(toInput, {
    dateFormat: "d.m.Y",
    disableMobile: true,
    maxDate: today,
    ...(disableDefaultDates
      ? {}
      : {
          defaultDate: toInput.value || today,
        }),
    onChange: function (selectedDates) {
      if (selectedDates.length) {
        const selected = selectedDates[0];
        fromPicker.set("maxDate", selected);
        if (
          fromPicker.selectedDates.length &&
          fromPicker.selectedDates[0] > selected
        ) {
          fromPicker.setDate(selected, true);
        }
      }
      updateClearFiltersButton();
    },
  });

  [fromInput, toInput].forEach((input) => {
    input.addEventListener("input", function () {
      updateClearFiltersButton();
    });
  });

  // Set mutual boundaries if dates already exist
  if (typeof fromPicker !== "undefined" && fromPicker.selectedDates.length) {
    if (typeof toPicker !== "undefined")
      toPicker.set("minDate", fromPicker.selectedDates[0]);
  }
  if (typeof toPicker !== "undefined" && toPicker.selectedDates.length) {
    if (typeof fromPicker !== "undefined")
      fromPicker.set("maxDate", toPicker.selectedDates[0]);
  }

  // Set dates if they are completely absent and not prohibited
  if (!disableDefaultDates) {
    let datesSet = false;

    if (!fromInput.value && typeof fromPicker !== "undefined") {
      fromPicker.setDate(sixDaysAgo, true);
      datesSet = true;
    }
    if (!toInput.value && typeof toPicker !== "undefined") {
      toPicker.setDate(today, true);
      datesSet = true;
    }

    // Apply filters if we have dates (either default or already set) and no URL parameters exist
    const urlParams = new URLSearchParams(window.location.search);
    if (!urlParams.toString()) {
      // If dates are already set in HTML or we just set them
      if (fromInput.value && toInput.value) {
        setTimeout(() => {
          // Double check that dates are actually set in flatpickr
          if (
            typeof fromPicker !== "undefined" &&
            typeof toPicker !== "undefined" &&
            fromPicker.selectedDates.length > 0 &&
            toPicker.selectedDates.length > 0
          ) {
            applyAllFilters();
          } else {
            // Try to set dates in flatpickr if they're not set
            if (fromInput.value && typeof fromPicker !== "undefined")
              fromPicker.setDate(fromInput.value, true);
            if (toInput.value && typeof toPicker !== "undefined")
              toPicker.setDate(toInput.value, true);
            setTimeout(() => {
              applyAllFilters();
            }, 50);
          }
        }, 100);
      }
    }
  }

  // Function to handle county change
  function handleCountyChange(selectedCounty) {
    // Reset townTouched flag when county changes
    townTouched = false;

    if (typeof townChoices !== "undefined") {
      townChoices.clearStore();
      townChoices.setChoices([], "value", "label", true);

      // Clear native town select value
      if (townSelect) {
        townSelect.value = "";
      }

      const county = window.databaseCounties.find(
        (c) => c.county === selectedCounty
      );
      if (county && Array.isArray(county.towns) && county.towns.length > 0) {
        const townOptions = county.towns.map((town) => ({
          value: town,
          label: town,
        }));
        townChoices.setChoices(townOptions, "value", "label", true);
        townChoices.enable();
      } else {
        townChoices.disable();
        // Hide town reset button when resetting county
        const townResetButton = document.getElementById("reset_town");
        if (townResetButton) {
          townResetButton.style.display = "none";
        }
      }
    }

    updateClearFiltersButton();
    updateResetButtons();
  }

  // Update Town when County is selected
  if (
    countySelect &&
    typeof window.databaseCounties !== "undefined" &&
    Array.isArray(window.databaseCounties)
  ) {
    countySelect.addEventListener("change", function () {
      const selectedCounty = this.value;
      handleCountyChange(selectedCounty);
    });
  }

  // Set values from URL
  function prefillFiltersFromURL() {
    const params = new URLSearchParams(window.location.search);

    if (params.has("firstname")) {
      document.getElementById("filter-firstname").value =
        params.get("firstname");
    }
    if (params.has("surname")) {
      document.getElementById("filter-surname").value = params.get("surname");
    }
    if (params.has("nee")) {
      document.getElementById("filter-nee").value = params.get("nee");
    }
    if (params.has('fullname')) {
        const fullnameInput = document.getElementById('filter-fullname');
        if (fullnameInput) {
             fullnameInput.value = params.get('fullname');
        }
    }
    if (params.has("category") && typeof categoryChoices !== "undefined") {
      categoryChoices.setChoiceByValue(params.get("category"));
    }

    if (params.has("county")) {
      const countyVal = params.get("county");
      countyChoices.setChoiceByValue(countyVal);

      const county = window.databaseCounties.find(
        (c) => c.county === countyVal
      );
      if (county && county.towns.length > 0) {
        const townOptions = county.towns.map((town) => ({
          value: town,
          label: town,
        }));
        townChoices.setChoices(townOptions, "value", "label", true);
        townChoices.enable();

        // Set town only after setChoices completion (via setTimeout)
        if (params.has("town")) {
          const townVal = params.get("town");
          setTimeout(() => {
            townChoices.setChoiceByValue(townVal);
          }, 0);
        }
      } else {
        townChoices.clearChoices();
        townChoices.disable();
      }
    }

    if (params.has("from")) {
      fromInput.value = params.get("from");
    }
    if (params.has("to")) {
      toInput.value = params.get("to");
    }
    if (params.has("status") && statusSelect) {
      statusSelect.value = params.get("status");
    }
    if (params.has("pub") && pubSelect) {
      pubSelect.value = params.get("pub");
    }
    if (params.has("type") && typeSelect) {
      typeSelect.value = params.get("type");
    }
	
  }
  prefillFiltersFromURL();

  // Apply filters shortly after URL prefill so the list reflects prefilled values
  setTimeout(() => {
    try {
      if (typeof applyAllFilters === "function") {
        applyAllFilters();
      }
    } catch (e) {
      // no-op
    }
  }, 300);

  // Sync autofilled values with Choices after URL prefilling
  setTimeout(() => {
    // Check for autofilled county and sync with Choices
    if (countySelect && countySelect.value && countySelect.value.trim()) {
      const autofilledCounty = countySelect.value.trim();

      const countyExists =
        window.databaseCounties &&
        window.databaseCounties.some((c) => c.county === autofilledCounty);

      if (countyExists && window.countyChoices) {
        // Set the autofilled value in Choices
        window.countyChoices.setChoiceByValue(autofilledCounty);

        // Populate towns for this county
        const county = window.databaseCounties.find(
          (c) => c.county === autofilledCounty
        );

        if (county && county.towns && county.towns.length > 0) {
          const townOptions = county.towns.map((town) => ({
            value: town,
            label: town,
          }));
          if (window.townChoices) {
            window.townChoices.setChoices(townOptions, "value", "label", true);
            window.townChoices.enable();
            townSelect.disabled = false;

            // Check if town has autofilled value and sync it (only if town wasn't manually touched)
            if (!townTouched && townSelect.value && townSelect.value.trim()) {
              const autofilledTown = townSelect.value.trim();

              const townExists = county.towns.some((t) => t === autofilledTown);

              if (townExists) {
                window.townChoices.setChoiceByValue(autofilledTown);
                townTouched = true;
              }
            } else {
            }
          } else {
          }
        } else {
        }
      } else {
      }
    } else {
    }

    // Update UI after syncing autofilled values
    updateResetButtons();
    updateClearFiltersButton();
  }, 150);

  // Handle late autofill on text inputs as well (e.g., Chrome fills after pageshow)
  window.addEventListener("pageshow", () => {
    let runs = 0;
    const maxRuns = 10; // ~2s
    const timer = setInterval(() => {
      runs += 1;
      ["filter-firstname", "filter-surname", "filter-nee", 'filter-fullname'].forEach((id) => {
        const input = document.getElementById(id);
        if (!input) return;
        if (input.value && input.value.trim()) {
          const resetButton = document.getElementById(
            id.replace("filter-", "reset_")
          );
          if (resetButton) resetButton.style.display = "flex";
        }
      });
      updateResetButtons();
      updateClearFiltersButton();
      if (runs >= maxRuns) clearInterval(timer);
    }, 200);
  });

  // Pagination
  function renderPagination(totalPages) {
    paginationWrapper.innerHTML = "";

    const createBtn = (
      label,
      page,
      disabled = false,
      isActive = false,
      type = ""
    ) => {
      const btn = document.createElement("button");
      btn.textContent = label;
      if (isActive) btn.classList.add("active");
      if (type) {
        btn.classList.add("arrow");
        btn.dataset.type = type;
        btn.disabled = disabled;
      }
      btn.addEventListener("click", () => {
        if (!btn.disabled) {
          currentPage = page;
          localStorage.setItem("dn_current_page", page);
          updateVisibleRows();
        }
      });
      return btn;
    };

    const perPage =
      typeof window.choicesPerPage !== "undefined"
        ? parseInt(window.choicesPerPage.getValue(true), 10)
        : 10;
    const total = Math.ceil(rows.length / perPage);
    const isSinglePage = total <= 1;

    paginationWrapper.appendChild(
      createBtn("Â«Â«", 1, currentPage === 1 || isSinglePage, false, "first")
    );
    paginationWrapper.appendChild(
      createBtn(
        "â€¹",
        Math.max(currentPage - 1, 1),
        currentPage === 1 || isSinglePage,
        false,
        "prev"
      )
    );

    if (total <= 5) {
      for (let i = 1; i <= total; i++) {
        paginationWrapper.appendChild(
          createBtn(i, i, false, currentPage === i)
        );
      }
    } else {
      if (currentPage <= 2) {
        for (let i = 1; i <= 3; i++) {
          paginationWrapper.appendChild(
            createBtn(i, i, false, currentPage === i)
          );
        }
        paginationWrapper.appendChild(document.createTextNode(" ... "));
        paginationWrapper.appendChild(
          createBtn(total, total, false, currentPage === total)
        );
      } else if (currentPage >= total - 1) {
        paginationWrapper.appendChild(
          createBtn(1, 1, false, currentPage === 1)
        );
        paginationWrapper.appendChild(document.createTextNode(" ... "));
        for (let i = total - 2; i <= total; i++) {
          paginationWrapper.appendChild(
            createBtn(i, i, false, currentPage === i)
          );
        }
      } else {
        paginationWrapper.appendChild(
          createBtn(1, 1, false, currentPage === 1)
        );
        paginationWrapper.appendChild(document.createTextNode(" ... "));
        for (let i = currentPage - 1; i <= currentPage + 1; i++) {
          paginationWrapper.appendChild(
            createBtn(i, i, false, currentPage === i)
          );
        }
        paginationWrapper.appendChild(document.createTextNode(" ... "));
        paginationWrapper.appendChild(
          createBtn(total, total, false, currentPage === total)
        );
      }
    }

    paginationWrapper.appendChild(
      createBtn(
        "â€º",
        Math.min(currentPage + 1, total),
        currentPage === total || isSinglePage,
        false,
        "next"
      )
    );
    paginationWrapper.appendChild(
      createBtn(
        "Â»Â»",
        total,
        currentPage === total || isSinglePage,
        false,
        "last"
      )
    );
  }

  function updateVisibleRows() {
    if (!container) return;

    const perPage =
      typeof window.choicesPerPage !== "undefined"
        ? parseInt(window.choicesPerPage.getValue(true), 10)
        : 10;

    const totalPages = Math.max(Math.ceil(rows.length / perPage), 1);
    const clampedPage = Math.min(currentPage, totalPages);

    if (currentPage !== clampedPage) {
      currentPage = clampedPage;
      localStorage.setItem("dn_current_page", clampedPage);
    }

    container.innerHTML = "";
    rows.forEach((row) => container.appendChild(row));

    const start = (currentPage - 1) * perPage;
    const end = start + perPage;

    rows.forEach((row, i) => {
      row.style.display = i >= start && i < end ? "" : "none";
    });

    renderPagination(totalPages);
  }

  // Filtering
  function applyAllFilters() {
    const firstNameInput = document
      .getElementById("filter-firstname")
      .value.toLowerCase()
      .trim();
    const surnameInput = document
      .getElementById("filter-surname")
      .value.toLowerCase()
      .trim();
    const neeInput = document
      .getElementById("filter-nee")
      .value.toLowerCase()
      .trim();
    const countyInput = countySelect
      ? countySelect.value.toLowerCase().trim()
      : "";
    const fullNameInput =
        document
        .getElementById('filter-fullname')
        ?.value?.toLowerCase()
        .trim() || '';
		
    // Get town value from Choices.js if available, otherwise from select
    let townInput = "";
    if (townTouched && window.townChoices) {
      townInput = window.townChoices.getValue(true)?.toLowerCase().trim() || "";
    } else if (townTouched && townSelect) {
      townInput = townSelect.value.toLowerCase().trim();
    }

    const dateFromInput = fromInput.value.trim();
    const dateToInput = toInput.value.trim();
    const categoryInput = categorySelect
      ? categorySelect.value.toLowerCase().trim()
      : "";

    // Add pub/status/type filters
    const pubValue = pubSelect?.value || "all";
    const statusValue = statusSelect?.value || "all";
    const typeValue = typeSelect?.value || "all";

    const parseDate = (str) => {
      if (!str) return null;
      const [d, m, y] = str.split(".");
      if (d && m && y) return new Date(`${y}-${m}-${d}`);
      return null;
    };

    const fromDate = parseDate(dateFromInput);
    const toDate = parseDate(dateToInput);

    rows = allRows.filter((row) => {
      // Pub/Status filtering
      const rowStatus = row.dataset.status || "";
      const rowPub = row.dataset.pub || "";
      const isFavorite = row.dataset.fav === "1";
      const isAuto = row.dataset.auto === "1";

      // Find status cell (second to last cell)
      const statusCell = row.querySelector(
        ".funeral-homes-table__cell:nth-last-child(2)"
      );
      const statusText = statusCell
        ? statusCell.textContent.trim().toLowerCase()
        : "";

      let matchPub = false;
      switch (pubValue) {
        case "all":
          matchPub = true;
          break;
        case "favorites":
          matchPub = isFavorite;
          break;
        case "draft":
          matchPub =
            rowStatus === "draft" ||
            rowPub === "draft" ||
            statusText === "draft";
          break;
        case "publish":
          matchPub =
            rowStatus === "publish" ||
            rowPub === "publish" ||
            statusText === "published";
          break;
        case "createbyme":
          matchPub = !isAuto;
          break;
        case "pending":
          matchPub =
            rowStatus === "pending" ||
            rowPub === "pending" ||
            statusText === "pending";
          break;
        case "overdue":
          matchPub =
            rowStatus === "overdue" ||
            rowPub === "overdue" ||
            statusText === "overdue";
          break;
        case "payment":
          matchPub =
            rowStatus === "payment" ||
            rowPub === "payment" ||
            statusText === "payment";
          break;
        default:
          matchPub = true;
      }

      let matchStatus =
        statusValue === "all" ||
        rowStatus === statusValue ||
        rowPub === statusValue;

      // Type filtering - use data-type attribute
      let matchType = true;
      if (typeValue !== "all") {
        const rowType = (row.dataset.type || "").toLowerCase().trim();
        const filterValue = typeValue.toLowerCase().trim();
        matchType = rowType === filterValue;
      }

      // If pub/status/type filters don't pass, return false immediately
      if (!matchPub || !matchStatus || !matchType) {
        return false;
      }

      // Rest of filtering (name, surname, date, county, town, category)
      let fullNameRaw = row.dataset?.name ?? "";

      if (fullNameRaw === "") {
        // Prioritize span from .death-notice__name
        const nameCellSpan = row.querySelector(
          ".death-notice__name>span:last-child"
        );

        if (nameCellSpan) {
          fullNameRaw = nameCellSpan.textContent.trim();
        } else {
          // Alternative: 2nd table cell if not death notice
          const fallbackCell = row.querySelector(
            ".funeral-homes-table__cell:nth-child(2)"
          );
          if (fallbackCell) {
            fullNameRaw = fallbackCell.textContent.trim();
          }
        }
      }

      const fullName = fullNameRaw.toLowerCase();

      let surnamePart = "",
        neePart = "",
        firstNamePart = fullName;

      // Try multiple regex patterns for nee
      const regexPatterns = [
        /^(.*?)\s*\(nÃ©e\s*(.*?)\),\s*(.*)$/i, // nÃ©e (encoded)
        /^(.*?)\s*\(née\s*(.*?)\),\s*(.*)$/i, // née (proper)
        /^(.*?)\s*\(nee\s*(.*?)\),\s*(.*)$/i, // nee (simple)
        /^(.*?)\s*\(n\.e\.e\.\s*(.*?)\),\s*(.*)$/i, // n.e.e.
        /^(.*?)\s*\(n\.e\.\s*(.*?)\),\s*(.*)$/i, // n.e.
      ];

      let match = null;
      for (const regex of regexPatterns) {
        match = fullName.match(regex);
        if (match) {
          if (neeInput) {
          }
          break;
        }
      }

      if (match) {
        surnamePart = match[1]?.trim() || "";
        neePart = match[2]?.trim() || "";
        firstNamePart = match[3]?.trim() || "";
      } else {
        const alt = fullName.split(",");
        if (alt.length >= 2) {
          surnamePart = alt[0].trim();
          firstNamePart = alt[1].trim();
        } else {
          firstNamePart = fullName;
        }
      }

      const cells = row.querySelectorAll(".funeral-homes-table__cell");
      let dateText = "";
      let postDate = null;

      // Check the 4th column specifically first
      const fourthCell = row.children[3];
      if (fourthCell) {
        const text = fourthCell.textContent.trim();
        const dateMatch = text.match(/(\d{2}\.\d{2}\.\d{4})/);
        if (dateMatch) {
          const extractedDate = dateMatch[1];
          dateText = extractedDate;
          postDate = parseDate(extractedDate);
        }
      }

      // If no date found in 4th column, check all cells
      if (!postDate) {
        for (const cell of cells) {
          const text = cell.textContent.trim();
          const dateMatch = text.match(/(\d{2}\.\d{2}\.\d{4})/);
          if (dateMatch) {
            const extractedDate = dateMatch[1];
            dateText = extractedDate;
            postDate = parseDate(extractedDate);
            break;
          }
        }
      }

      const categoryCell = row.children[1];
      const rowCategory = (categoryCell?.textContent || "")
        .toLowerCase()
        .trim();

      // Normalize category strings for matching
      const normalizeCategory = (cat) => {
        // Special case for Cemetery & Crematoria
        if (
          cat === "cemetery & crematoria" ||
          cat === "cemetery-crematoria" ||
          cat === "cemetery &  crematoria"
        ) {
          return "cemetery & crematoria";
        }
        // Remove & and extra spaces for other categories
        return cat.replace(/&\s*/g, "").replace(/\s+/g, " ").trim();
      };

      const normalizedRowCategory = normalizeCategory(rowCategory);
      const normalizedCategoryInput = normalizeCategory(categoryInput);

      const matchesCategory =
        !categoryInput ||
        normalizedRowCategory.includes(normalizedCategoryInput);

      const countyCell1 =
        typeof countyColumnIndex === "number"
          ? row.children[countyColumnIndex]
          : null;
      const countyCell2 = row.children[3];
      const townCell =
        typeof townColumnIndex === "number"
          ? row.children[townColumnIndex]
          : null;

      const rowCounty1 = (countyCell1?.textContent || "").toLowerCase().trim();
      const rowCounty2 = (countyCell2?.textContent || "").toLowerCase().trim();
      const rowTown = (townCell?.textContent || "").toLowerCase().trim();

      const matchesFirstName =
        !firstNameInput || firstNamePart.includes(firstNameInput);

      const matchesSurname =
        !surnameInput || surnamePart.includes(surnameInput);

      const matchesNee = !neeInput || neePart.includes(neeInput);

      const matchesFullName = (() => {
          if (!fullNameInput) return true;
          // Split input into words and trim each word
          const searchWords = fullNameInput
              .split(/\s+/)
              .map((word) => word.trim())
              .filter((word) => word.length > 0);

           // Check if all search words match at least one of the name parts
           return searchWords.every((searchWord) => {
               return (
                   firstNamePart.includes(searchWord) ||
                   surnamePart.includes(searchWord) ||
                   neePart.includes(searchWord)
               );
           });
       })();

      // Debug nee matching
      if (neeInput) {
      }

      const rowCounties = (
        row.dataset.allCounties ||
        row.dataset.all_counties ||
        ""
      )
        .toLowerCase()
        .split(",")
        .map((c) => c.trim());
      const rowTowns = (row.dataset.allTowns || row.dataset.all_towns || "")
        .toLowerCase()
        .split(",")
        .map((t) => t.trim());

      const allCountiesData = (
        row.dataset.allCounties ||
        row.dataset.all_counties ||
        ""
      ).toLowerCase();
      const matchesCounty =
        !countyInput ||
        rowCounty1.includes(countyInput) ||
        rowCounty2.includes(countyInput) ||
        allCountiesData.includes(countyInput);
      const matchesTown = !townInput || rowTowns.includes(townInput);

      let matchesDate = true;
      if (fromDate && postDate) matchesDate = postDate >= fromDate;
      if (matchesDate && toDate && postDate) matchesDate = postDate <= toDate;

      return (
        matchesFirstName &&
        matchesSurname &&
        matchesNee &&
		matchesFullName &&		
        matchesCounty &&
        matchesTown &&
        matchesDate &&
        matchesCategory
      );
    });

    currentPage = 1;
    localStorage.setItem("dn_current_page", 1);
    updateVisibleRows();
    updateEmptyState();

    // Show "X results for" block
    const summaryBlock = document.getElementById("results-summary");
    const countEl = summaryBlock?.querySelector("#results-count");
    const queryEl = summaryBlock?.querySelector("#results-query");
    const queryValue = document
      .getElementById("filter-firstname")
      ?.value.trim();

    if (summaryBlock) {
      const hasFilters =
        firstNameInput || surnameInput || neeInput || countyInput || townInput;

      if (firstNameInput) {
        countEl.textContent = rows.length;
        queryEl.textContent = queryValue || "";
        summaryBlock.style.display = "block";
      } else {
        summaryBlock.style.display = "none";
      }
    }
  }

  // Search and Clear buttons
  document
    .getElementById("search-button")
    .addEventListener("click", function () {
      const form = document.querySelector(".filters__form");
      const targetUrl = buildFilterURL();

      // Reset sorting
      document.querySelectorAll(".sort-button").forEach((btn) => {
        btn.dataset.state = "default";
      });

      // (optional) reset pub/status/category selects
      if (typeof pubChoices !== "undefined") pubChoices.setChoiceByValue("all");
      if (typeof statusChoices !== "undefined")
        statusChoices.setChoiceByValue("all");
      if (typeof categoryChoices !== "undefined")
        categoryChoices.setChoiceByValue("");

      if (form?.dataset.url) {
        window.location.href = targetUrl;
      } else {
        applyAllFilters();
        history.replaceState({}, "", targetUrl);
      }
    });

  // Trigger search on Enter within the filters form, avoiding select opening
  const filtersFormEl = document.querySelector(".filters__form");
  if (filtersFormEl) {
    const handleEnter = (e) => {
      if (e.key !== "Enter") return;
      // If focused inside Choices search input, ignore
      const inChoicesSearchInput =
        e.target &&
        e.target.classList &&
        e.target.classList.contains("choices__input");
      if (inChoicesSearchInput) return;

      e.preventDefault();
      if (typeof e.stopImmediatePropagation === "function")
        e.stopImmediatePropagation();
      e.stopPropagation();
      try {
        window.countyChoices &&
          window.countyChoices.hideDropdown &&
          window.countyChoices.hideDropdown();
        window.townChoices &&
          window.townChoices.hideDropdown &&
          window.townChoices.hideDropdown();
        window.categoryChoices &&
          window.categoryChoices.hideDropdown &&
          window.categoryChoices.hideDropdown();
      } catch (_) {}
      if (
        document.activeElement &&
        typeof document.activeElement.blur === "function"
      ) {
        document.activeElement.blur();
      }
      const form = document.querySelector(".filters__form");
      const targetUrl = buildFilterURL();
      if (form?.dataset.url) {
        window.location.href = targetUrl;
      } else {
        applyAllFilters();
        history.replaceState({}, "", targetUrl);
      }
    };

    filtersFormEl.addEventListener("keydown", handleEnter, true);
    filtersFormEl.addEventListener("keyup", handleEnter, true);
    filtersFormEl.addEventListener("keypress", handleEnter, true);
  }

  document
    .getElementById("clear-button")
    .addEventListener("click", function () {
      // Clear all text fields
      document.getElementById("filter-firstname").value = "";
      document.getElementById("filter-surname").value = "";
      document.getElementById("filter-nee").value = "";
	  
      const fullnameInput = document.getElementById('filter-fullname');
      if (fullnameInput) {
          fullnameInput.value = '';
      }

      // Clear dates and reset min/max constraints
      fromInput.value = "";
      toInput.value = "";
      if (typeof fromPicker !== "undefined") fromPicker.clear();
      if (typeof toPicker !== "undefined") toPicker.clear();

      // Reset min/max date constraints
      if (typeof fromPicker !== "undefined") fromPicker.set("maxDate", today);
      if (typeof toPicker !== "undefined") toPicker.set("minDate", null);

      fromInput.dispatchEvent(new Event("input"));
      toInput.dispatchEvent(new Event("input"));

      // Reset county - clear and set default state
      if (typeof countyChoices !== "undefined") {
        countyChoices.clearStore();
        countyChoices.setChoices([], "value", "label", true);

        // Re-populate with original options
        if (Array.isArray(window.databaseCounties)) {
          const countyOptions = window.databaseCounties.map((entry) => ({
            value: entry.county,
            label: entry.county,
          }));
          countyChoices.setChoices(countyOptions, "value", "label", true);
        }
      }

      // Reset town - clear and set default state
      if (typeof townChoices !== "undefined") {
        townChoices.clearStore();
        townChoices.setChoices([], "value", "label", true);
        townChoices.disable();
      }

      // Reset value manually (in case Choices doesn't set them)
      countySelect.value = "";
      townSelect.value = "";

      // Reset selects
      if (typeof statusChoices !== "undefined" && statusChoices) {
        statusChoices.setChoiceByValue("all");
      }

      if (typeof pubChoices !== "undefined" && pubChoices) {
        pubChoices.setChoiceByValue("all");
      }

      if (typeof typeChoices !== "undefined" && typeChoices) {
        typeChoices.setChoiceByValue("all");
      }

      // Reset category - clear and set default state
      if (typeof categoryChoices !== "undefined") {
        categoryChoices.clearStore();
        categoryChoices.setChoices([], "value", "label", true);

        // Re-populate with original options
        if (Array.isArray(window.databaseCategories)) {
          const categoryOptions = window.databaseCategories.map((cat) => ({
            value: cat,
            label: cat,
          }));
          categoryChoices.setChoices(categoryOptions, "value", "label", true);
        }
      }

      // Reset value manually
      if (categorySelect) categorySelect.value = "";

      // Reset touch flag
      townTouched = false;

      // Apply filters and hide buttons
      // Make sure indices are found before filtering
      if (countyColumnIndex === null || townColumnIndex === null) {
        const headerCells = document.querySelectorAll(
          ".funeral-homes-table__header .funeral-homes-table__cell"
        );
        headerCells.forEach((cell, index) => {
          const text = cell.textContent.trim().toLowerCase();
          if (text.includes("county")) countyColumnIndex = index;
          if (text.includes("town")) townColumnIndex = index;
        });
      }
      applyAllFilters();
      updateVisibleRows();
      updateResetButtons();
      updateClearFiltersButton();

      // Clear URL parameters
      history.replaceState({}, "", window.location.pathname);
      setTimeout(updateClearFiltersButton, 0);
    });

  // Update URL on filtering
  function buildFilterURL() {
    const params = new URLSearchParams();

    const firstName = document.getElementById("filter-firstname")?.value.trim();
    const surname = document.getElementById("filter-surname")?.value.trim();
    const nee = document.getElementById("filter-nee")?.value.trim();
    const county = countySelect?.value.trim();
    const fullname = document
        .getElementById('filter-fullname')
        ?.value.trim();
    // Get town value from Choices.js if available, otherwise from select
    let town = "";
    if (townTouched && window.townChoices) {
      town = window.townChoices.getValue(true)?.trim() || "";
    } else if (townTouched && townSelect) {
      town = townSelect.value.trim();
    }

    const category = categorySelect?.value.trim();
    const type = typeSelect?.value.trim();
    const from = fromInput?.value.trim();
    const to = toInput?.value.trim();
    const status = statusSelect?.value.trim();
    const pub = pubSelect?.value.trim();

    if (firstName) params.set("firstname", firstName);
    if (surname) params.set("surname", surname);
    if (nee) params.set("nee", nee);
	if (fullname) params.set('fullname', fullname);
    if (county) params.set("county", county);
    if (town) params.set("town", town);
    if (category) params.set("category", category);
    if (type && type !== "all") params.set("type", type);
    if (from) params.set("from", from);
    if (to) params.set("to", to);
    if (status && status !== "all") params.set("status", status);
    if (pub && pub !== "all") params.set("pub", pub);

    const baseURL =
      document.querySelector(".filters__form")?.dataset.url ||
      window.location.pathname;
    return baseURL + "?" + params.toString();
  }

  // Manage visibility of reset buttons and Clear Filters button
  function updateResetButtons() {
    const resetButtons = document.querySelectorAll(".form-user__reset-btn");
    resetButtons.forEach((button) => {
      const inputId = button.id.replace("reset_", "filter-");
      const input = document.getElementById(inputId);

      if (!input) return;

      let hasValue = false;

      // Check value for Choices selects
      const isChoicesSelect =
        input.classList.contains("choices__input") ||
        input.closest(".choices") ||
        ["filter-county", "filter-town", "filter-category"].includes(inputId);

      if (isChoicesSelect) {
        // For Choices selects check selected value
        const choicesInstance =
          window[
            `${inputId.replace("filter-", "").replace("custom_", "")}Choices`
          ];

        if (choicesInstance) {
          const selectedValue = choicesInstance.getValue(true);
          // For Town consider townTouched flag
          if (inputId === "filter-town") {
            hasValue =
              townTouched && selectedValue && selectedValue.trim() !== "";
          } else {
            hasValue = selectedValue && selectedValue.trim() !== "";
          }
        } else {
          hasValue = input.value && input.value.trim() !== "";
        }
      } else {
        // For regular fields
        hasValue = input.value && input.value.trim() !== "";
      }

      button.style.display = hasValue ? "flex" : "none";
    });
  }

  function updateClearFiltersButton() {
    const clearButton = document.getElementById("clear-button");

    // Check values of all filters
    const filters = [
      document.getElementById("filter-firstname")?.value.trim(),
      document.getElementById("filter-surname")?.value.trim(),
      document.getElementById("filter-nee")?.value.trim(),
	  document.getElementById('filter-fullname')?.value.trim(),
      fromInput?.value.trim(),
      toInput?.value.trim(),
    ];

    // Check Choices selects separately
    let hasChoicesFilter = false;

    // County
    if (window.countyChoices) {
      const countyValue = window.countyChoices.getValue(true);
      if (countyValue && countyValue.trim()) {
        hasChoicesFilter = true;
      }
    }

    // Town
    if (!hasChoicesFilter && window.townChoices && townTouched) {
      const townValue = window.townChoices.getValue(true);
      if (townValue && townValue.trim()) {
        hasChoicesFilter = true;
      }
    }

    // Category
    if (!hasChoicesFilter && window.categoryChoices) {
      const categoryValue = window.categoryChoices.getValue(true);
      if (categoryValue && categoryValue.trim()) {
        hasChoicesFilter = true;
      }
    }

    // Type
    if (!hasChoicesFilter && window.typeChoices) {
      const typeValue = window.typeChoices.getValue(true);
      if (typeValue && typeValue.trim() && typeValue !== "all") {
        hasChoicesFilter = true;
      }
    }

    const hasFilter = filters.some((val) => val) || hasChoicesFilter;

    const urlParams = new URLSearchParams(window.location.search);
    const hasAnyUrlParam = Array.from(urlParams.keys()).length > 0;

    if (clearButton.classList.contains("no-hide")) {
      clearButton.style.display = "";
    } else {
      clearButton.style.display = hasFilter || hasAnyUrlParam ? "" : "none";
    }
  }

  // Add handlers to inputs
  ["filter-firstname", "filter-surname", "filter-nee", 'filter-fullname'].forEach((id) => {
    const input = document.getElementById(id);
    if (input) {
      input.addEventListener("input", function () {
        updateResetButtons();
        updateClearFiltersButton();
      });
    }
  });

  // Click on individual field reset buttons
  ["reset_firstname", "reset_surname", "reset_nee", 'reset_fullname'].forEach((id) => {
    const button = document.getElementById(id);
    if (button) {
      button.addEventListener("click", function () {
        const inputId = id.replace("reset_", "filter-");
        const input = document.getElementById(inputId);
        if (input) {
          input.value = "";
          input.dispatchEvent(new Event("input"));
        }
      });
    }
  });

  // Check immediately on load
  updateResetButtons();
  updateClearFiltersButton();

  // Check for autofilled values in text inputs and sync with UI
  setTimeout(() => {
    ["filter-firstname", "filter-surname", "filter-nee", 'filter-fullname'].forEach((id) => {
      const input = document.getElementById(id);
      if (input) {
        if (input.value && input.value.trim()) {
          // Update reset button visibility for autofilled values
          const resetButton = document.getElementById(
            id.replace("filter-", "reset_")
          );
          if (resetButton) {
            resetButton.style.display = "flex";
          }
        }
      } else {
      }
    });

    // Update UI after checking autofilled values
    updateResetButtons();
    updateClearFiltersButton();
  }, 150);

  // sorting
  const sortButtons = document.querySelectorAll(".sort-button");

  if (sortButtons.length > 0) {
    const headerCells = document.querySelectorAll(
      ".funeral-homes-table__header .funeral-homes-table__cell"
    );
    const sortKeyToIndex = {};

    headerCells.forEach((cell, index) => {
      const button = cell.querySelector(".sort-button");
      if (button && button.dataset.sort) {
        sortKeyToIndex[button.dataset.sort] = index;
      }
    });

    sortButtons.forEach((button) => {
      button.addEventListener("click", () => {
        const sortKey = button.dataset.sort;
        const colIndex = sortKeyToIndex[sortKey];

        if (typeof colIndex === "undefined") return;

        const currentState = button.dataset.state || "default";
        const nextState =
          currentState === "default"
            ? "desc"
            : currentState === "desc"
            ? "asc"
            : "desc";
        button.dataset.state = nextState;

        document.querySelectorAll(".sort-button").forEach((btn) => {
          if (btn !== button) btn.dataset.state = "default";
        });

        const parseDate = (str) => {
          const [d, m, y] = (str || "").split(".");
          return new Date(`${y}-${m}-${d}`);
        };

        const getText = (cell) => cell?.textContent.trim().toLowerCase() || "";

        rows = rows.slice().sort((a, b) => {
          const aCell = a.children[colIndex];
          const bCell = b.children[colIndex];

          switch (sortKey) {
            case "publish":
            case "date": {
              // Try to get date from the first span with date--list class (4th column)
              let aText = "";
              let bText = "";

              // Check if we're in the 4th column (date column)
              if (
                typeof a.dataset?.date !== "undefined" &&
                typeof b.dataset?.date !== "undefined"
              ) {
                aText = a.dataset.date.trim();
                bText = b.dataset.date.trim();

                // Parse dates in Y-m-d or Y-m-d H:i:s format (from data-date attribute)
                const aDate = new Date(aText);
                const bDate = new Date(bText);
                return nextState === "asc" ? aDate - bDate : bDate - aDate;
              } else if (colIndex === 3 || colIndex === 7) {
                // Check for spans with date classes - prioritize .date--list, fallback to .date--grid, then cell text
                const aDateSpan =
                  aCell?.querySelector(".date--list") ||
                  aCell?.querySelector(".date--grid");
                const bDateSpan =
                  bCell?.querySelector(".date--list") ||
                  bCell?.querySelector(".date--grid");
                aText = aDateSpan
                  ? aDateSpan.textContent.trim()
                  : getText(aCell);
                bText = bDateSpan
                  ? bDateSpan.textContent.trim()
                  : getText(bCell);
              } else {
                aText = getText(aCell);
                bText = getText(bCell);
              }

              // If no date found in span, try to extract date from cell text using regex
              if (!aText.match(/\d{2}\.\d{2}\.\d{4}/)) {
                const aCellText = aCell?.textContent.trim() || "";
                const aDateMatch = aCellText.match(/(\d{2}\.\d{2}\.\d{4})/);
                if (aDateMatch) aText = aDateMatch[1];
              }

              if (!bText.match(/\d{2}\.\d{2}\.\d{4}/)) {
                const bCellText = bCell?.textContent.trim() || "";
                const bDateMatch = bCellText.match(/(\d{2}\.\d{2}\.\d{4})/);
                if (bDateMatch) bText = bDateMatch[1];
              }

              // PATCH: For rows with extra addresses, get date from the main row (first .date--list span)
              if (
                !aText.match(/\d{2}\.\d{2}\.\d{4}/) &&
                a.classList.contains("has-extra-addresses")
              ) {
                const mainRowDateSpan = a.querySelector(
                  ".main-address-row .date--list"
                );
                if (mainRowDateSpan) {
                  aText = mainRowDateSpan.textContent.trim();
                }
              }

              if (
                !bText.match(/\d{2}\.\d{2}\.\d{4}/) &&
                b.classList.contains("has-extra-addresses")
              ) {
                const mainRowDateSpan = b.querySelector(
                  ".main-address-row .date--list"
                );
                if (mainRowDateSpan) {
                  bText = mainRowDateSpan.textContent.trim();
                }
              }

              const aDate = parseDate(aText);
              const bDate = parseDate(bText);
              return nextState === "asc" ? bDate - aDate : aDate - bDate;
            }

            case "map": {
              const aHasIcon = !!aCell?.querySelector(
                ".death-notice__map-icon"
              );
              const bHasIcon = !!bCell?.querySelector(
                ".death-notice__map-icon"
              );
              return nextState === "asc"
                ? aHasIcon === bHasIcon
                  ? 0
                  : aHasIcon
                  ? -1
                  : 1
                : aHasIcon === bHasIcon
                ? 0
                : aHasIcon
                ? 1
                : -1;
            }

            case "status": {
              const getStatus = (cell) => {
                const select = cell?.querySelector("select");
                return select ? select.value : getText(cell);
              };

              const aStatus = getStatus(aCell);
              const bStatus = getStatus(bCell);

              return nextState === "asc"
                ? aStatus.localeCompare(bStatus)
                : bStatus.localeCompare(aStatus);
            }

            case "condolences": {
              const aChecked = !!aCell?.querySelector(".is--toggler")?.checked;
              const bChecked = !!bCell?.querySelector(".is--toggler")?.checked;
              return nextState === "asc"
                ? aChecked === bChecked
                  ? 0
                  : aChecked
                  ? -1
                  : 1
                : aChecked === bChecked
                ? 0
                : aChecked
                ? 1
                : -1;
            }

            case "county": {
              // Get the main county (first in data-all-counties) for sorting
              const getMainCounty = (row) => {
                const allCounties =
                  row.dataset.allCounties || row.dataset.all_counties;
                if (allCounties) {
                  // Take the first county from the comma-separated list
                  return allCounties.split(",")[0].trim().toLowerCase();
                }
                // Fallback to cell text if no data-all-counties
                return getText(row.children[colIndex]);
              };

              const aCounty = a.dataset?.county
                ? a.dataset.county.trim()
                : getMainCounty(a);
              const bCounty = b.dataset?.county
                ? b.dataset.county.trim()
                : getMainCounty(b);
              return nextState === "asc"
                ? aCounty.localeCompare(bCounty)
                : bCounty.localeCompare(aCounty);
            }

            case "town": {
              const aTown = a.dataset?.town
                ? a.dataset.town.trim()
                : getText(aCell);
              const bTown = b.dataset?.town
                ? b.dataset.town.trim()
                : getText(bCell);

              return nextState === "asc"
                ? aTown.localeCompare(bTown)
                : bTown.localeCompare(aTown);
            }

            case "type": {
              // Sort by 7th column (type column)
              const aType = a.dataset?.type
                ? a.dataset.type
                : getText(a.children[6]);
              const bType = b.dataset?.type
                ? b.dataset.type
                : getText(b.children[6]);

              return nextState === "asc"
                ? aType.localeCompare(bType)
                : bType.localeCompare(aType);
            }

            case "name": {
              // Get name from the span inside .death-notice__name
              const getName = (row) => {
                // Check for data-author attribute (used in condolences table)
                if (row.dataset?.author) {
                  return row.dataset.author.toLowerCase().trim();
                }

                // Check for data-name attribute (used in gallery table)
                if (row.dataset?.name) {
                  return row.dataset.name.toLowerCase().trim();
                }

                const nameCellSpan = row.querySelector(
                  ".death-notice__name > span:last-child"
                );
                if (nameCellSpan) {
                  let nameText = nameCellSpan.textContent.trim().toLowerCase();
                  // Remove content in parentheses for sorting purposes
                  nameText = nameText.replace(/\s*\([^)]*\)\s*/g, "");
                  return nameText;
                }
                // Fallback to cell text
                let fallbackName = getText(aCell);
                // Remove content in parentheses for sorting purposes
                fallbackName = fallbackName.replace(/\s*\([^)]*\)\s*/g, "");
                return fallbackName;
              };

              const aName = getName(a);
              const bName = getName(b);

              return nextState === "asc"
                ? aName.localeCompare(bName)
                : bName.localeCompare(aName);
            }

            case "total": {
              // Sort by numeric value in the cell
              const getNumericValue = (cell) => {
                const text = cell?.textContent.trim() || "0";
                const number = parseInt(text, 10);
                return isNaN(number) ? 0 : number;
              };

              const aValue = getNumericValue(aCell);
              const bValue = getNumericValue(bCell);

              return nextState === "asc" ? aValue - bValue : bValue - aValue;
            }

            case "today": {
              // Sort by numeric value in the cell
              const getNumericValue = (cell) => {
                const text = cell?.textContent.trim() || "0";
                const number = parseInt(text, 10);
                return isNaN(number) ? 0 : number;
              };

              const aValue = getNumericValue(aCell);
              const bValue = getNumericValue(bCell);

              return nextState === "asc" ? aValue - bValue : bValue - aValue;
            }

            case "category": {
              const aCategory = getText(aCell);
              const bCategory = getText(bCell);

              return nextState === "asc"
                ? aCategory.localeCompare(bCategory)
                : bCategory.localeCompare(aCategory);
            }

            case "surname": {
              // Sort by surname (for gallery table)
              const aSurname = a.dataset?.surname
                ? a.dataset.surname.toLowerCase().trim()
                : getText(aCell);
              const bSurname = b.dataset?.surname
                ? b.dataset.surname.toLowerCase().trim()
                : getText(bCell);

              return nextState === "asc"
                ? aSurname.localeCompare(bSurname)
                : bSurname.localeCompare(aSurname);
            }

            case "email": {
              // Sort by email (for gallery table)
              const aEmail = a.dataset?.email
                ? a.dataset.email.toLowerCase().trim()
                : getText(aCell);
              const bEmail = b.dataset?.email
                ? b.dataset.email.toLowerCase().trim()
                : getText(bCell);

              return nextState === "asc"
                ? aEmail.localeCompare(bEmail)
                : bEmail.localeCompare(aEmail);
            }

            default: {
              const aText = getText(aCell);
              const bText = getText(bCell);
              return nextState === "asc"
                ? bText.localeCompare(aText)
                : aText.localeCompare(bText);
            }
          }
        });

        updateVisibleRows();
      });
    });
  }

  // card view
  const gridViewButton = document.querySelector(".view-grid__item.is--grid");
  const listViewButton = document.querySelector(".view-grid__item.is--list");
  const noticeLoop = document.querySelector(".funeral-homes-table__body");
  const noticeHeader = document.querySelector(".funeral-homes-table__header");

  function updatePerPageOptions(mode) {
    if (!perPageSelect) return;

    const isDeathNotices = window.location.pathname.includes("/death-notices/");
    const newOptions = [6, 12, 18, 24, 30];
    const currentValue = parseInt(perPageSelect.value, 10);

    // Clear existing options
    perPageSelect.innerHTML = "";
    newOptions.forEach((value) => {
      const option = document.createElement("option");
      option.value = value;
      option.textContent = value;
      perPageSelect.appendChild(option);
    });

    // Set to the closest matching value
    const closest =
      newOptions.find((v) => v >= currentValue) ||
      newOptions[newOptions.length - 1];
    perPageSelect.value = closest;

    // Re-initialize Choices.js
    if (typeof window.choicesPerPage !== "undefined") {
      window.choicesPerPage.destroy();
      window.choicesPerPage = new Choices(perPageSelect, {
        shouldSort: false,
        searchEnabled: false,
        itemSelectText: "",
      });
    }

    // Keep the current page when switching views
    updateVisibleRows();
  }

  function toggleViewMode(mode) {
    document.body.classList.toggle("is--grid-view", mode === "grid");
    document.body.classList.toggle("is--list-view", mode === "list");

    if (noticeHeader)
      noticeHeader.style.display = mode === "grid" ? "none" : "";

    if (gridViewButton)
      gridViewButton.classList.toggle("active", mode === "grid");
    if (listViewButton)
      listViewButton.classList.toggle("active", mode === "list");

    updatePerPageOptions(mode);
    localStorage.setItem("viewMode", mode);
  }

  if (gridViewButton && listViewButton) {
    gridViewButton.addEventListener("click", () => toggleViewMode("grid"));
    listViewButton.addEventListener("click", () => toggleViewMode("list"));

    const saved = localStorage.getItem("viewMode");
    if (saved) toggleViewMode(saved);
  }

  // Add handlers for pub/status filters
  if (statusSelect) {
    statusSelect.addEventListener("change", function () {
      applyAllFilters(); // Restore filtering for sorting
      updateResetButtons(); // Update reset buttons
    });
  }

  if (pubSelect) {
    pubSelect.addEventListener("change", function () {
      applyAllFilters(); // Restore filtering for sorting
      updateClearFiltersButton();
      updateResetButtons(); // Update reset buttons
    });
  }

  if (typeSelect) {
    typeSelect.addEventListener("change", function () {
      applyAllFilters(); // Restore filtering for sorting
      updateClearFiltersButton();
      updateResetButtons(); // Update reset buttons
    });
  }

  // Make sure indices are found before filtering
  if (countyColumnIndex === null || townColumnIndex === null) {
    const headerCells = document.querySelectorAll(
      ".funeral-homes-table__header .funeral-homes-table__cell"
    );
    headerCells.forEach((cell, index) => {
      const text = cell.textContent.trim().toLowerCase();
      if (text.includes("county")) countyColumnIndex = index;
      if (text.includes("town")) townColumnIndex = index;
    });
  }

  // Apply filters only if there are URL parameters (prefill)
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.toString()) {
    applyAllFilters(); // Apply filters only when prefilling from URL
  }
  updateVisibleRows();
  updateResetButtons(); // Update reset buttons on page load

  // Manage visibility of reset buttons and Clear Filters button

  // Variables
  // Read hidden autofill probes (text inputs) and mirror into selects/Choices
  (function syncFromAutofillProbes() {
    try {
      const countyProbe = document.getElementById("autofill-county-probe");
      const townProbe = document.getElementById("autofill-town-probe");
      if (!countyProbe && !townProbe) return;

      const trySync = () => {
        const countyVal = (countyProbe?.value || "").trim();
        const townVal = (townProbe?.value || "").trim();
        if (countyVal) {
          const exists =
            Array.isArray(window.databaseCounties) &&
            window.databaseCounties.some((c) => c.county === countyVal);
          if (exists) {
            if (window.countyChoices) {
              window.countyChoices.setChoiceByValue(countyVal);
            } else if (countySelect) {
              countySelect.value = countyVal;
            }
            const county = window.databaseCounties.find(
              (c) => c.county === countyVal
            );
            if (county && window.townChoices) {
              const townOptions = county.towns.map((t) => ({
                value: t,
                label: t,
              }));
              window.townChoices.setChoices(
                townOptions,
                "value",
                "label",
                true
              );
              window.townChoices.enable();
              townSelect.disabled = false;
            }
            if (townVal && countyVal && window.townChoices) {
              if (Array.isArray(window.databaseCounties)) {
                const county = window.databaseCounties.find(
                  (c) => c.county === countyVal
                );
                if (county && county.towns.includes(townVal)) {
                  window.townChoices.setChoiceByValue(townVal);
                  townTouched = true;
                }
              }
            }
            updateResetButtons();
            updateClearFiltersButton();
            return true;
          }
        }
        return false;
      };

      // Try immediately and with a few retries (browsers may late-fill probes)
      let attempts = 0;
      const maxAttempts = 20;
      const iv = setInterval(() => {
        attempts += 1;
        if (trySync() || attempts >= maxAttempts) clearInterval(iv);
      }, 200);

      window.addEventListener("pageshow", () => {
        setTimeout(trySync, 0);
      });
    } catch (e) {}
  })();
});
