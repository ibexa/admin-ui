(function (global, doc, ibexa, Translator) {
    const SELECTOR_VISIBILITY_CHECKBOXES = '#ibexa-tab-location-view-locations .ibexa-content-locations__visibility-checkbox';
    const SELECTOR_VISIBILITY_FORM = 'form[name="location_update_visibility_data"]';
    const form = doc.querySelector(SELECTOR_VISIBILITY_FORM);
    const visibilityCheckboxes = doc.querySelectorAll(SELECTOR_VISIBILITY_CHECKBOXES);
    const refreshContentTree = () => {
        doc.body.dispatchEvent(new CustomEvent('ibexa-content-tree-refresh'));
    };
    const onVisibilityUpdated = ({ target }) => {
        const toggleLabel = target
            .closest('.ibexa-content-locations__visibility-toggler')
            .querySelector('.ibexa-content-locations__visibility-toggler-label');

        toggleLabel.classList.toggle('ibexa-content-locations__visibility-toggler-label--hidden');
    };
    const handleUpdateError = ({ target }, error) => {
        target.checked = !target.checked;
        target.closest('.ibexa-toggle').classList.toggle('ibexa-toggle--is-checked', target.checked);
        ibexa.helpers.notification.showErrorNotification(error);
    };
    const handleUpdateSuccess = (event, { message }) => {
        onVisibilityUpdated(event);
        ibexa.helpers.notification.showSuccessNotification(message);
        refreshContentTree();
    };
    const handleUpdateResponse = async (response) => {
        const responseData = await response.json().catch(() => null);

        if (response.status !== 200 || !responseData) {
            const defaultErrorMessage = Translator.trans(
                /*@Desc("Something went wrong. Try to refresh the page or contact your administrator.")*/ 'error.request.default_msg',
            );

            throw new Error(responseData?.errors?.join(' ') || defaultErrorMessage);
        }

        return responseData;
    };
    const updateVisibility = (event) => {
        const toggler = event.target.closest('.ibexa-toggle');

        form.querySelector('#location_update_visibility_data_location').value = event.target.value;
        form.querySelector('#location_update_visibility_data_hidden').checked = !event.target.checked;

        const request = new Request(form.action, {
            method: 'POST',
            body: new FormData(form),
            mode: 'same-origin',
            credentials: 'same-origin',
        });

        toggler.classList.add('ibexa-toggle--is-disabled');

        fetch(request)
            .then(handleUpdateResponse)
            .then(handleUpdateSuccess.bind(null, event))
            .finally(() => {
                toggler.classList.remove('ibexa-toggle--is-disabled');
            })
            .catch(handleUpdateError.bind(null, event));
    };

    visibilityCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', updateVisibility, false);
    });
})(window, window.document, window.ibexa, window.Translator);
