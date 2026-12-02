import React, { useContext } from 'react';

import { CheckboxInput } from '@ids-components/components/Checkbox';

import { SelectedContentTypesContext } from '../search/search';
import { AllowedContentTypesContext } from '../../universal.discovery.module';

import Collapsible from '../collapsible/collapsible';
import { getAdminUiConfig } from '@ibexa-admin-ui/src/bundle/Resources/public/js/scripts/helpers/context.helper';

const ContentTypeSelector = () => {
    const adminUiConfig = getAdminUiConfig();
    const { contentTypes: contentTypesMap } = adminUiConfig;
    const allowedContentTypes = useContext(AllowedContentTypesContext);
    const [selectedContentTypes, dispatchSelectedContentTypesAction] = useContext(SelectedContentTypesContext);
    const getContentTypeGroupTitle = (contentTypeGroup) => `${contentTypeGroup.charAt(0).toUpperCase()}${contentTypeGroup.slice(1)}`;
    const handleContentTypeSelect = (contentTypeIdentifier) => {
        const action = { contentTypeIdentifier };

        action.type = selectedContentTypes.includes(contentTypeIdentifier) ? 'REMOVE_CONTENT_TYPE' : 'ADD_CONTENT_TYPE';

        dispatchSelectedContentTypesAction(action);
    };

    return (
        <>
            {Object.entries(contentTypesMap).map(([contentTypeGroup, contentTypes]) => {
                const isHiddenGroup = contentTypes.every(
                    (contentType) => allowedContentTypes && !allowedContentTypes.includes(contentType.identifier),
                );

                if (isHiddenGroup) {
                    return null;
                }

                return (
                    <Collapsible key={contentTypeGroup} title={getContentTypeGroupTitle(contentTypeGroup)}>
                        <ul className="c-content-type-selector-list">
                            {contentTypes.map((contentType) => {
                                const isHidden = allowedContentTypes && !allowedContentTypes.includes(contentType.identifier);

                                if (isHidden) {
                                    return null;
                                }

                                return (
                                    <li key={contentType.identifier} className="c-content-type-selector-list__item">
                                        <div className="ids-choice-input-field">
                                            <div className="ids-choice-input-field__input-wrapper c-content-type-selector-list__checkbox">
                                                <CheckboxInput
                                                    id={`ibexa-search-content-type-${contentType.identifier}`}
                                                    value={contentType.identifier}
                                                    onChange={() => handleContentTypeSelect(contentType.identifier)}
                                                    checked={selectedContentTypes.includes(contentType.identifier)}
                                                />
                                            </div>
                                            <label
                                                className="ids-choice-input-label ids-choice-input-field__label c-content-type-selector-list__label"
                                                htmlFor={`ibexa-search-content-type-${contentType.identifier}`}
                                                title={contentType.name}
                                                data-tooltip-container-selector=".c-udw-tab"
                                            >
                                                {contentType.name}
                                            </label>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    </Collapsible>
                );
            })}
        </>
    );
};

export default ContentTypeSelector;
