import Chip from '@ibexa-design-system/src/bundle/Resources/public/ts/components/chip';

(function (global, doc, ibexa, flatpickr, React, ReactDOMClient) {
    const { escapeHTML, escapeHTMLAttribute } = ibexa.helpers.text;
    const { dangerouslySetInnerHTML } = ibexa.helpers.dom;
    const { getInstance } = ibexa.helpers.objectInstances;
    let getUsersTimeout;
    const SELECTOR_TAG = '.ids-chip';
    const token = doc.querySelector('meta[name="CSRF-Token"]').content;
    const siteaccess = doc.querySelector('meta[name="SiteAccess"]').content;
    const filters = doc.querySelector('.ibexa-filters');
    const clearBtn = filters.querySelector('.ids-btn--clear');
    const applyBtn = filters.querySelector('.ids-btn--apply');
    const contentTypeSelect = doc.querySelector('.ibexa-filters__item--content-type .ibexa-filters__select');
    const sectionSelect = filters.querySelector(
        '.ibexa-filters__item--section .ibexa-input--select, .ibexa-filters__item--section .ids-dropdown__source select',
    );
    const lastModifiedDropdownNode = filters.querySelector(
        '.ibexa-filters__item--modified .ibexa-dropdown, .ibexa-filters__item--modified .ids-dropdown',
    );
    const lastModifiedSelectNode = filters.querySelector(
        '.ibexa-filters__item--modified .ibexa-input--select, .ibexa-filters__item--modified .ids-dropdown__source select',
    );
    const lastModifiedSelect = getInstance(lastModifiedDropdownNode);
    const lastModifiedDateRangeNode = doc.querySelector('.ibexa-filters__item--modified .ibexa-date-time-range-single');
    const lastModifiedDateRange = getInstance(lastModifiedDateRangeNode);
    const {
        periodSelector: lastModifiedPeriodSelector,
        startSelector: lastModifiedStartSelector,
        endSelector: lastModifiedEndSelector,
    } = lastModifiedDateRangeNode.dataset;
    const lastModifiedPeriod = doc.querySelector(lastModifiedPeriodSelector);
    const lastModifiedStartDate = doc.querySelector(lastModifiedStartSelector);
    const lastModifiedEndDate = doc.querySelector(lastModifiedEndSelector);
    const lastCreatedDropdownNode = filters.querySelector(
        '.ibexa-filters__item--created .ibexa-dropdown, .ibexa-filters__item--created .ids-dropdown',
    );
    const lastCreatedSelectNode = filters.querySelector(
        '.ibexa-filters__item--created .ibexa-input--select, .ibexa-filters__item--created .ids-dropdown__source select',
    );
    const lastCreatedSelect = getInstance(lastCreatedDropdownNode);
    const lastCreatedDateRangeNode = doc.querySelector('.ibexa-filters__item--created .ibexa-date-time-range-single');
    const lastCreatedDateRange = getInstance(lastCreatedDateRangeNode);
    const {
        periodSelector: lastCreatedPeriodSelector,
        startSelector: lastCreatedStartDateSelector,
        endSelector: lastCreatedEndDateSelector,
    } = lastCreatedDateRangeNode.dataset;
    const lastCreatedPeriod = doc.querySelector(lastCreatedPeriodSelector);
    const lastCreatedStartDate = doc.querySelector(lastCreatedStartDateSelector);
    const lastCreatedEndDate = doc.querySelector(lastCreatedEndDateSelector);
    const creatorInput = doc.querySelector('.ibexa-filters__item--creator input:not([type="hidden"])');
    const isInitializedCreatorInput = !!creatorInput.value;
    const creatorInputBtnClear = doc.querySelector(
        '.ibexa-filters__item--creator .ids-clear-btn, .ibexa-filters__item--creator .ibexa-input-text-wrapper__action-btn--clear',
    );
    const searchCreatorInput = doc.querySelector('#search_creator');
    const usersList = doc.querySelector('.ibexa-filters__item--creator .ibexa-filters__user-list');
    const contentTypeCheckboxes = doc.querySelectorAll('.ibexa-content-type-selector__item [type="checkbox"]');
    const selectSubtreeBtn = doc.querySelector('.ibexa-filters__item--subtree .ibexa-tag-view-select__btn-select-path');
    const subtreeInput = doc.querySelector('#search_subtree');
    const showMoreBtns = doc.querySelectorAll('.ibexa-content-type-selector__show-more');
    const clearFilters = (event) => {
        event.preventDefault();

        const option = contentTypeSelect.querySelector('option');
        const defaultText = option.dataset.default;
        const lastModifiedDataRange = doc.querySelector(lastModifiedSelectNode.dataset.targetSelector);
        const lastCreatedDataRange = doc.querySelector(lastCreatedSelectNode.dataset.targetSelector);
        const lastModifiedEnd = doc.querySelector(lastModifiedDataRange.dataset.endSelector);
        const lastCreatedEnd = doc.querySelector(lastCreatedDataRange.dataset.endSelector);

        option.innerHTML = defaultText;
        contentTypeCheckboxes.forEach((checkbox) => {
            checkbox.removeAttribute('checked');
            checkbox.checked = false;
        });

        if (sectionSelect) {
            sectionSelect[0].selected = true;
        }

        lastModifiedSelect.selectFirstOption();
        lastCreatedSelect.selectFirstOption();
        lastModifiedPeriod.value = '';
        lastModifiedEnd.value = '';
        lastCreatedPeriod.value = '';
        lastCreatedEnd.value = '';
        subtreeInput.value = '';

        handleResetUser();

        event.target.closest('form').submit();
    };
    const toggleDisabledStateOnApplyBtn = () => {
        const contentTypeOption = contentTypeSelect.querySelector('option');
        const isContentTypeSelected = contentTypeOption.innerHTML !== contentTypeOption.dataset.default;
        const isSectionSelected = sectionSelect ? !!sectionSelect.value : false;
        const isCreatorSelected = !!searchCreatorInput.value !== isInitializedCreatorInput;
        const isSubtreeSelected = !!subtreeInput.value.trim().length;
        let isModifiedSelected = !!lastModifiedSelectNode.value;
        let isCreatedSelected = !!lastCreatedSelectNode.value;

        if (lastModifiedSelectNode.value === 'custom_range') {
            const lastModifiedStartDateValue = lastModifiedStartDate.value;
            const lastModifiedEndDateValue = lastModifiedEndDate.value;

            if (!lastModifiedStartDateValue || !lastModifiedEndDateValue) {
                isModifiedSelected = false;
            }
        }

        if (lastCreatedSelectNode.value === 'custom_range') {
            const lastCreatedStartDateValue = lastCreatedStartDate.value;
            const lastCreatedEndDateValue = lastCreatedEndDate.value;

            if (!lastCreatedStartDateValue || !lastCreatedEndDateValue) {
                isCreatedSelected = false;
            }
        }

        const isEnabled =
            isContentTypeSelected || isSectionSelected || isModifiedSelected || isCreatedSelected || isCreatorSelected || isSubtreeSelected;
        const methodName = isEnabled ? 'removeAttribute' : 'setAttribute';

        applyBtn[methodName]('disabled', !isEnabled);
        // ids-btn--disabled class no longer needed - native [disabled] attribute handles styling
    };
    const toggleDatesSelectVisibility = (event, select, dateRange) => {
        const datesRangeNode = doc.querySelector(event.target.dataset.targetSelector);

        if (select.value !== 'custom_range') {
            dateRange.toggleHidden(true);

            dateRange.clearDates();
            doc.querySelector(datesRangeNode.dataset.periodSelector).value = event.target.value;

            toggleDisabledStateOnApplyBtn();

            return;
        }

        dateRange.toggleHidden(false);
    };
    const filterByContentType = () => {
        const selectedCheckboxes = [...contentTypeCheckboxes].filter((checkbox) => checkbox.checked);
        const contentTypesText = selectedCheckboxes.map((checkbox) => escapeHTML(checkbox.dataset.name)).join(', ');
        const [option] = contentTypeSelect;
        const defaultText = option.dataset.default;

        dangerouslySetInnerHTML(option, contentTypesText || defaultText);

        toggleDisabledStateOnApplyBtn();
    };
    const getUsersList = (value) => {
        const body = JSON.stringify({
            ViewInput: {
                identifier: `find-user-by-name-${encodeURIComponent(value)}`,
                public: false,
                ContentQuery: {
                    FacetBuilders: {},
                    SortClauses: {},
                    Query: {
                        FullTextCriterion: `${value}*`,
                        ContentTypeIdentifierCriterion: creatorInput.dataset.contentTypeIdentifiers.split(','),
                    },
                    limit: 50,
                    offset: 0,
                },
            },
        });
        const request = new Request('/api/ibexa/v2/views', {
            method: 'POST',
            headers: {
                Accept: 'application/vnd.ibexa.api.View+json; version=1.1',
                'Content-Type': 'application/vnd.ibexa.api.ViewInput+json; version=1.1',
                'X-Siteaccess': siteaccess,
                'X-CSRF-Token': token,
            },
            body,
            mode: 'same-origin',
            credentials: 'same-origin',
        });

        fetch(request)
            .then((response) => response.json())
            .then(showUsersList);
    };
    const createUsersListItem = (user) => {
        const userNameHtmlEscaped = escapeHTML(user.TranslatedName);
        const userNameHtmlAttributeEscaped = escapeHTMLAttribute(user.TranslatedName);

        return `<li data-id="${user._id}" data-name="${userNameHtmlAttributeEscaped}" class="ibexa-filters__user-item">${userNameHtmlEscaped}</li>`;
    };
    const showUsersList = (data) => {
        const hits = data.View.Result.searchHits.searchHit;
        const users = hits.reduce((total, hit) => total + createUsersListItem(hit.value.Content), '');
        const methodName = users ? 'addEventListener' : 'removeEventListener';

        dangerouslySetInnerHTML(usersList, users);
        usersList.classList.remove('ibexa-filters__user-list--hidden');

        doc.querySelector('body')[methodName]('click', handleClickOutsideUserList, false);
    };
    const handleTyping = (event) => {
        const value = event.target.value.trim();

        window.clearTimeout(getUsersTimeout);

        if (value.length > 2) {
            getUsersTimeout = window.setTimeout(getUsersList.bind(null, value), 200);
        } else {
            usersList.classList.add('ibexa-filters__user-list--hidden');
            doc.querySelector('body').removeEventListener('click', handleClickOutsideUserList, false);
        }
    };
    const handleSelectUser = (event) => {
        searchCreatorInput.value = event.target.dataset.id;

        usersList.classList.add('ibexa-filters__user-list--hidden');

        creatorInput.value = event.target.dataset.name;

        doc.querySelector('body').removeEventListener('click', handleClickOutsideUserList, false);

        toggleDisabledStateOnApplyBtn();
    };
    const handleResetUser = () => {
        searchCreatorInput.value = '';

        creatorInput.value = '';
        creatorInput.removeAttribute('disabled');

        toggleDisabledStateOnApplyBtn();
    };
    const handleClickOutsideUserList = (event) => {
        if (event.target.closest('.ibexa-filters__item--creator')) {
            return;
        }

        creatorInput.value = '';
        usersList.classList.add('ibexa-filters__user-list--hidden');
        doc.querySelector('body').removeEventListener('click', handleClickOutsideUserList, false);
    };
    const removeSearchTag = (event) => {
        const tag = event.currentTarget.closest(SELECTOR_TAG);
        const form = event.currentTarget.closest('form');

        ibexa.helpers.tooltips.hideAll();
        tag.remove();
        form.submit();
    };
    const clearContentType = (event) => {
        const checkbox = doc.querySelector(event.currentTarget.closest('.ids-chip').dataset.targetSelector);

        checkbox.checked = false;
        removeSearchTag(event);
    };
    const clearSection = (event) => {
        if (sectionSelect) {
            sectionSelect[0].selected = true;
        }

        removeSearchTag(event);
    };
    const clearSubtree = (event) => {
        subtreeInput.value = '';
        removeSearchTag(event);
    };
    const clearDataRange = (event, select, dateRange) => {
        select.clearCurrentSelection();
        dateRange.clearDates();
        dateRange.toggleHidden(true);
        removeSearchTag(event);
    };
    const clearCreator = (event) => {
        handleResetUser();
        removeSearchTag(event);
    };
    const clearSearchTagBtnMethods = {
        section: (event) => clearSection(event),
        subtree: (event) => clearSubtree(event),
        creator: (event) => clearCreator(event),
        'content-types': (event) => clearContentType(event),
        'last-modified': (event) => clearDataRange(event, lastModifiedSelect, lastModifiedDateRange),
        'last-created': (event) => clearDataRange(event, lastCreatedSelect, lastCreatedDateRange),
    };
    const initSearchTagChips = () => {
        for (const tagType in clearSearchTagBtnMethods) {
            const chips = doc.querySelectorAll(`.ibexa-search-criteria-tags__tag--${tagType}.ids-chip`);

            chips.forEach((chip) => {
                if (!chip.dataset.idsInitialized) {
                    const chipInstance = new Chip(chip);

                    chipInstance.init();
                }

                chip.addEventListener('ids:chip:delete:before', clearSearchTagBtnMethods[tagType], false);
            });
        }
    };
    const showMoreContentTypes = (event) => {
        const btn = event.currentTarget;
        const contentTypesList = btn
            .closest('.ibexa-content-type-selector__list-wrapper')
            .querySelector('.ibexa-content-type-selector__list[hidden]');

        btn.setAttribute('hidden', true);
        contentTypesList.removeAttribute('hidden');
    };
    const selectSubtreeWidget = new ibexa.core.TagViewSelect({
        fieldContainer: doc.querySelector('.ibexa-filters__item--subtree'),
    });
    const udwContainer = doc.getElementById('react-udw');
    let udwRoot = null;
    const closeUDW = () => udwRoot.unmount();
    const confirmSubtreeUDW = (data) => {
        ibexa.helpers.tagViewSelect.buildItemsFromUDWResponse(
            data,
            (item) => item.pathString,
            (items) => {
                selectSubtreeWidget.addItems(items, true);

                closeUDW();
            },
        );
    };
    const openSubtreeUDW = (event) => {
        event.preventDefault();

        const config = JSON.parse(event.currentTarget.dataset.udwConfig);

        udwRoot = ReactDOMClient.createRoot(udwContainer);
        udwRoot.render(
            React.createElement(ibexa.modules.UniversalDiscovery, {
                onConfirm: confirmSubtreeUDW.bind(this),
                onCancel: closeUDW,
                multiple: true,
                ...config,
            }),
        );
    };

    filterByContentType();

    clearBtn.addEventListener('click', clearFilters, false);

    if (sectionSelect) {
        sectionSelect.addEventListener('change', toggleDisabledStateOnApplyBtn, false);
    }

    initSearchTagChips();

    lastModifiedPeriod.addEventListener('change', toggleDisabledStateOnApplyBtn, false);
    lastModifiedStartDate.addEventListener('change', toggleDisabledStateOnApplyBtn, false);
    lastModifiedEndDate.addEventListener('change', toggleDisabledStateOnApplyBtn, false);

    lastCreatedPeriod.addEventListener('change', toggleDisabledStateOnApplyBtn, false);
    lastCreatedStartDate.addEventListener('change', toggleDisabledStateOnApplyBtn, false);
    lastCreatedEndDate.addEventListener('change', toggleDisabledStateOnApplyBtn, false);

    subtreeInput.addEventListener('change', toggleDisabledStateOnApplyBtn, false);
    lastModifiedSelectNode.addEventListener(
        'change',
        (event) => toggleDatesSelectVisibility(event, lastModifiedSelectNode, lastModifiedDateRange),
        false,
    );
    lastCreatedSelectNode.addEventListener(
        'change',
        (event) => toggleDatesSelectVisibility(event, lastCreatedSelectNode, lastCreatedDateRange),
        false,
    );
    creatorInput.addEventListener('keyup', handleTyping, false);
    usersList.addEventListener('click', handleSelectUser, false);
    contentTypeCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', filterByContentType, false));
    showMoreBtns.forEach((showMoreBtn) => showMoreBtn.addEventListener('click', showMoreContentTypes, false));
    selectSubtreeBtn.addEventListener('click', openSubtreeUDW, false);
    creatorInputBtnClear.addEventListener('click', handleResetUser, false);
})(window, window.document, window.ibexa, window.flatpickr, window.React, window.ReactDOMClient);
