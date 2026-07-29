// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import ActionForm from './ActionForm.svelte';
import { render, fireEvent } from '@testing-library/svelte';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions';
import router from '@/core/router/router';
import { routes, actionsList } from '@/core/utils/consts';

jest.mock('@/core/api/api', () => ({
    default: jest.fn(() => Promise.resolve()),
    postAcs: jest.fn(() => Promise.resolve())
}));
const apiModule = require('@/core/api/api');
/*
 * Dropdown LDS component uses generateElementId to generate unique Ids to
 * dropdown options, so need to mock it to generate fixed ids in order
 * to be able to use snapshot testing. But DateTimePicker component
 * also uses generateElementId to set and id of "DateTimePicker"
 * to its component, and need to keep that value to prevent
 * failures on DateTimePicker initialization, which
 * would break every ActionForm test.
 */
jest.mock('@oat-sa-private/ui-core/dom/dom', () => ({
    generateElementId: jest.fn(e => {
        if (e === 'option') {
            return 'tao-option';
        }
        if (e === 'datetimepicker') {
            return 'datetimepicker';
        }
    })
}));

const interaction = {
    user: {
        name: 'Zelda',
        id: 'zelda-id'
    },
    resourceLinkId: 'resource-link-id',
    deliveryExecution: {
        startTs: '2020-11-26T10:10:17',
        id: 'inProgress-id'
    },
    positionLabel: 'Part 2',
    progressPercentage: 99
};

const categories = {
    a: 'a',
    b: 'b',
    c: 'c'
};
const subcategories = {
    a: {
        a1: 'a1',
        a2: 'a2'
    },
    b: {
        b1: 'b1',
        b2: 'b2'
    },
    c: {
        c1: 'c1'
    }
};

beforeEach(() => {
    selectedInteractionsStore.set([interaction]);
});
describe('ActionForm component rendering', () => {
    it('renders correctly', () => {
        const { container } = render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });
        expect(container).toMatchSnapshot();
    });
});

describe('Category/Subcategory dropdowns', () => {
    it('Subcategory dropdown is hidden when there is no category selected and visible when there is', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });
        let subcategoryDropdown = document.querySelector('button[title="Select a subcategory"]');

        expect(subcategoryDropdown).toBe(null);

        // select one category
        const categoryA = document.querySelectorAll('.select .option')[0];
        expect(categoryA).toHaveTextContent('a');
        await fireEvent.mouseUp(categoryA);
        subcategoryDropdown = document.querySelector('button[title="Select a subcategory"]');

        // dropdown is enabled
        expect(subcategoryDropdown).toBeEnabled();
    });

    it('Subcategory dropdown is hidden when selected category has only one subcategory', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });

        // select category "c"
        const categoryC = document.querySelectorAll('span.select > span span')[0];
        expect(categoryC).toHaveTextContent('c');

        const subcategoryDropdown = document.querySelector('button[title="Select a subcategory"]');
        expect(subcategoryDropdown).toBe(null);
    });

    it('Subcategory value is reset when category value changes', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });
        const categoryOptions = document.querySelectorAll('.cause-dropdowns-container >span')[0];

        // select one category
        const categoryA = categoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA).toHaveTextContent('a');
        await fireEvent.mouseUp(categoryA);

        let subcategoryDropdown = document.querySelector('button[title="Select a subcategory"]');
        const subcategoryOptions = document.querySelectorAll('.cause-dropdowns-container > span')[1];

        // select one subcategory
        const categoryA1 = subcategoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA1).toHaveTextContent('a1');
        await fireEvent.mouseUp(categoryA1);

        // Check that subcategory dropdown has selected value
        expect(subcategoryDropdown).toHaveTextContent('a1');

        // Select a different category
        const categoryB = categoryOptions.querySelectorAll('.select .option')[1];
        expect(categoryB).toHaveTextContent('b');
        await fireEvent.mouseUp(categoryB);

        // Check that subcategory dropdown has reset its value
        expect(subcategoryDropdown).toHaveTextContent('Select a subcategory');
    });
});

describe('manual time / current time switcher', () => {
    it('dateTimePicker visibility', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });

        const currentTimeRadioButton = document.querySelectorAll('.radio-group .radio')[0];
        const manualTimeRadioButton = document.querySelectorAll('.radio-group .radio')[1];
        let dateTimePicker = document.querySelector('.time-dateTimePicker-container');
        // current time is default selection and dateTimePicker is hidden
        expect(currentTimeRadioButton.querySelector('input')).toBeChecked();
        expect(manualTimeRadioButton.querySelector('input')).not.toBeChecked();
        expect(dateTimePicker).not.toBeInTheDocument();

        // If manual time is selected, dateTimePicker gets visible
        await fireEvent.click(manualTimeRadioButton.querySelector('input'));
        dateTimePicker = document.querySelector('.time-dateTimePicker-container');
        expect(dateTimePicker).toBeInTheDocument();
    });

    it('manual time is reset when current time is selected again', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });

        const currentTimeRadioButton = document.querySelectorAll('.radio-group .radio')[0];
        const manualTimeRadioButton = document.querySelectorAll('.radio-group .radio')[1];
        await fireEvent.click(manualTimeRadioButton.querySelector('input'));
        let flatPickrDay = document.querySelector('.flatpickr-day');
        const selectedDayLabel = flatPickrDay.getAttribute('aria-label');
        // set manual time mode
        await fireEvent.click(manualTimeRadioButton.querySelector('input'));

        // select a flatPickrDay
        await fireEvent.click(flatPickrDay);
        flatPickrDay = document.querySelector(`[aria-label="${selectedDayLabel}"]`);
        expect(flatPickrDay).toHaveClass('selected');

        // set current time and check clicked flatPickerDay is no longer selected
        await fireEvent.click(currentTimeRadioButton.querySelector('input'));
        flatPickrDay = document.querySelector(`[aria-label="${selectedDayLabel}"]`);
        expect(flatPickrDay).toBeNull();
    });
});

describe('form validation', () => {
    it('category, subcategory, and message are required', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });
        const submitButton = document.querySelector('button[type="submit"]');
        const categoryOptions = document.querySelectorAll('.cause-dropdowns-container >span')[0];
        const message = document.querySelector('textarea');

        // submit button is default disabled
        expect(submitButton).toBeDisabled();

        // Set category
        const categoryA = categoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA).toHaveTextContent('a');
        await fireEvent.mouseUp(categoryA);
        expect(submitButton).toBeDisabled();

        // set a subcategory
        const subcategoryOptions = document.querySelectorAll('.cause-dropdowns-container > span')[1];
        const categoryA1 = subcategoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA1).toHaveTextContent('a1');
        await fireEvent.mouseUp(categoryA1);
        expect(submitButton).toBeDisabled();

        // set a message
        message.value = 'this would work?';
        await fireEvent.input(message);
        expect(submitButton).toBeEnabled();

        // reset category (subcategory is set to '')
        const categoryB = categoryOptions.querySelectorAll('.select .option')[1];
        expect(categoryB).toHaveTextContent('b');
        await fireEvent.mouseUp(categoryB);
        expect(submitButton).toBeDisabled();
    });

    it('category, subcategory,extra_time and message are required', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.extendTime
        });
        const submitButton = document.querySelector('button[type="submit"]');
        const categoryOptions = document.querySelectorAll('.cause-dropdowns-container >span')[0];
        const message = document.querySelector('textarea');
        const extraTime = document.querySelector('input');

        // submit button is default disabled
        expect(submitButton).toBeDisabled();

        // set a valid extraTime
        extraTime.value = 12;
        await fireEvent.input(extraTime);
        // submit button is enabled
        expect(submitButton).toBeDisabled();

        // Set category
        const categoryA = categoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA).toHaveTextContent('a');
        await fireEvent.mouseUp(categoryA);
        expect(submitButton).toBeDisabled();

        // set a subcategory
        const subcategoryOptions = document.querySelectorAll('.cause-dropdowns-container > span')[1];
        const categoryA1 = subcategoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA1).toHaveTextContent('a1');
        await fireEvent.mouseUp(categoryA1);
        expect(submitButton).toBeDisabled();

        // set a message
        message.value = 'this would work?';
        await fireEvent.input(message);
        expect(submitButton).toBeEnabled();

        // reset category (subcategory is set to '')
        const categoryB = categoryOptions.querySelectorAll('.select .option')[1];
        expect(categoryB).toHaveTextContent('b');
        await fireEvent.mouseUp(categoryB);
        expect(submitButton).toBeDisabled();
    });

    it('extra_time invalid values', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.extendTime
        });
        const submitButton = document.querySelector('button[type="submit"]');
        const extraTime = document.querySelector('input');

        extraTime.value = 'abc';
        await fireEvent.input(extraTime);
        expect(submitButton).toBeDisabled();

        extraTime.value = -1;
        await fireEvent.input(extraTime);
        expect(submitButton).toBeDisabled();

        extraTime.value = '';
        await fireEvent.input(extraTime);
        expect(submitButton).toBeDisabled();

        extraTime.value = null;
        await fireEvent.input(extraTime);
        expect(submitButton).toBeDisabled();
    });

    it('when selected manual time, to set a manual time is required', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });
        const submitButton = document.querySelector('button[type="submit"]');
        const categoryOptions = document.querySelectorAll('.cause-dropdowns-container >span')[0];
        const message = document.querySelector('textarea');
        const manualTimeRadioButton = document.querySelectorAll('.radio-group .radio')[1];
        let flatPickrDay = document.querySelector('.flatpickr-day');
        // submit button is default disabled
        expect(submitButton).toBeDisabled();

        // Set category
        const categoryA = categoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA).toHaveTextContent('a');
        await fireEvent.mouseUp(categoryA);
        expect(submitButton).toBeDisabled();

        // set a subcategory
        const subcategoryOptions = document.querySelectorAll('.cause-dropdowns-container > span')[1];
        const categoryA1 = subcategoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA1).toHaveTextContent('a1');
        await fireEvent.mouseUp(categoryA1);
        expect(submitButton).toBeDisabled();

        // set a message
        message.value = 'this would work?';
        await fireEvent.input(message);

        // submit button is enabled
        expect(submitButton).toBeEnabled();

        // submit button is disabled if manual time is selected
        await fireEvent.click(manualTimeRadioButton.querySelector('input'));
        expect(submitButton).toBeDisabled();

        // when selected a manual date, submit is enabled again
        flatPickrDay = document.querySelector('.flatpickr-day');
        await fireEvent.click(flatPickrDay);
        expect(submitButton).toBeEnabled();
    });

    it('when selected category has only one subcategory subcategory field is not present but valid', async () => {
        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });
        const submitButton = document.querySelector('button[type="submit"]');
        const categoryOptions = document.querySelectorAll('.cause-dropdowns-container >span')[0];
        const message = document.querySelector('textarea');

        // submit button is default disabled
        expect(submitButton).toBeDisabled();

        // Set category
        const categoryC = categoryOptions.querySelectorAll('span.listbox span')[3];
        expect(categoryC).toHaveTextContent('c');
        await fireEvent.mouseUp(categoryC);
        expect(submitButton).toBeDisabled();

        const subcategoryDropdown = document.querySelector('button[title="Select a subcategory"]');
        expect(subcategoryDropdown).toBe(null);
        expect(submitButton).toBeDisabled();

        // set a message
        message.value = 'this would work?';
        await fireEvent.input(message);

        // submit button is enabled
        expect(submitButton).toBeEnabled();
    });
});

describe('redirections', () => {
    it('on cancel button click, redirects to details', async () => {
        router.goBack = jest.fn();

        render(ActionForm, {
            categories,
            subcategories,
            type: actionsList.report
        });
        const cancelButton = document.querySelector('button[aria-label="Cancel"]');
        await fireEvent.click(cancelButton);
        expect(router.goBack).toHaveBeenCalled();
    });
});

describe('report redirections', () => {
    it('on submit button click, submits form and redirects to monitoring', async () => {
        router.redirect = jest.fn();

        render(ActionForm, {
            type: actionsList.report,
            categories,
            subcategories
        });

        const submitButton = document.querySelector('button[type="submit"]');
        const categoryOptions = document.querySelectorAll('.cause-dropdowns-container >span')[0];
        const message = document.querySelector('textarea');

        // submit button is default disabled
        expect(submitButton).toBeDisabled();

        // Set category
        const categoryA = categoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA).toHaveTextContent('a');
        await fireEvent.mouseUp(categoryA);
        expect(submitButton).toBeDisabled();

        // set a subcategory
        const subcategoryOptions = document.querySelectorAll('.cause-dropdowns-container > span')[1];
        const categoryA1 = subcategoryOptions.querySelectorAll('.select .option')[0];
        expect(categoryA1).toHaveTextContent('a1');
        await fireEvent.mouseUp(categoryA1);
        expect(submitButton).toBeDisabled();

        // set a message
        message.value = 'my custom message';
        await fireEvent.input(message);

        // submit button is enabled
        expect(submitButton).toBeEnabled();
        await fireEvent.click(submitButton);
        expect(router.redirect).toHaveBeenCalledWith(routes.home);
        const receivedFormData = apiModule.postAcs.mock.calls[0][0];
        expect(receivedFormData[0].reason_msg).toBe('my custom message');
        expect(receivedFormData[0].resource_link_id).toBe('resource-link-id');
        expect(receivedFormData[0].delivery_execution_id).toBe('inProgress-id');
        expect(receivedFormData[0].sub).toBe('zelda-id');
        expect(receivedFormData[0].action).toBe('report');
        expect(receivedFormData[0].reason_code).toBe('a1');
        expect(receivedFormData[0].incident_time).toBeDefined();
    });
});

describe('terminate redirections', () => {
    beforeEach(async () => {
        router.redirect = jest.fn();

        render(ActionForm, {
            type: actionsList.terminate,
            categories,
            subcategories,
            requiresConfirmation: true
        });

        const submitButton = document.querySelector('button[type="submit"]');
        const categoryOptions = document.querySelectorAll('.cause-dropdowns-container >span')[0];
        const message = document.querySelector('textarea');

        // submit button is default disabled
        expect(submitButton).toBeDisabled();

        // Set category
        const categoryA = categoryOptions.querySelectorAll('span.listbox .option')[0];
        expect(categoryA).toHaveTextContent('a');
        await fireEvent.mouseUp(categoryA);
        expect(submitButton).toBeDisabled();

        // set a subcategory
        const subcategoryOptions = document.querySelectorAll('.cause-dropdowns-container > span')[1];
        const categoryA1 = subcategoryOptions.querySelectorAll('span.listbox .option')[0];
        expect(categoryA1).toHaveTextContent('a1');
        await fireEvent.mouseUp(categoryA1);
        expect(submitButton).toBeDisabled();

        // set a message
        message.value = 'my custom message';
        await fireEvent.input(message);

        // submit button is enabled
        expect(submitButton).toBeEnabled();
        await fireEvent.click(submitButton);
        expect(router.redirect).not.toHaveBeenCalled();
    });

    it('on submit button click opens confirmation dialog', async () => {
        const dialog = document.querySelector('.dialog');
        expect(dialog).not.toBe(null);
    });

    it('on dialog confirmation submits ACS data and redirects to main screen', async () => {
        apiModule.postAcs.mockClear();
        router.redirect = jest.fn();
        const confirmButton = document.querySelectorAll('.dialog button')[1];
        await fireEvent.click(confirmButton);
        expect(router.redirect).toHaveBeenCalledWith(routes.home);
        const receivedFormData = apiModule.postAcs.mock.calls[0][0];
        expect(receivedFormData[0].reason_msg).toBe('my custom message');
        expect(receivedFormData[0].resource_link_id).toBe('resource-link-id');
        expect(receivedFormData[0].delivery_execution_id).toBe('inProgress-id');
        expect(receivedFormData[0].sub).toBe('zelda-id');
        expect(receivedFormData[0].action).toBe('terminate');
        expect(receivedFormData[0].reason_code).toBe('a1');
        expect(receivedFormData[0].incident_time).toBeDefined();
    });

    it('on dialog cancel closes confirmation dialog', async () => {
        router.redirect = jest.fn();
        const cancelButton = document.querySelectorAll('.dialog button')[0];
        await fireEvent.click(cancelButton);
        expect(router.redirect).not.toBeCalled();
    });
});

// Test suite
describe('Extra time', () => {
    // Mock data
    const mockInteractions = [
        {
            deliveryExecution: { id: '1', startTs: '2023-01-01T00:00:00Z' },
            user: { name: 'User1', id: 'user1' },
            timers: { extra: { maxTime: 1200000 } } // 20 minutes
        },
        {
            deliveryExecution: { id: '2', startTs: '2023-01-01T00:00:00Z' },
            user: { name: 'User2', id: 'user2' },
            timers: { extra: { maxTime: 600000 } } // 10 minutes
        }
    ];

    beforeEach(() => {
        selectedInteractionsStore.set(mockInteractions);
        apiModule.postAcs.mockClear();
        apiModule.postAcs.mockImplementation(() => Promise.resolve());
    });

    it('calculates extra_time correctly for extendTime action', async () => {
        const { container } = render(ActionForm, {
            type: actionsList.extendTime,
            categories,
            subcategories
        });

        const submitButton = container.querySelector('button[type="submit"]');
        const categoryOptions = container.querySelectorAll('.cause-dropdowns-container >span')[0];
        const message = container.querySelector('textarea');
        const extraTime = container.querySelector('input');

        // set a valid extraTime
        extraTime.value = 10;
        await fireEvent.input(extraTime);

        // Set category
        const categoryA = categoryOptions.querySelectorAll('.select .option')[0];
        await fireEvent.mouseUp(categoryA);

        // set a subcategory
        const subcategoryOptions = container.querySelectorAll('.cause-dropdowns-container > span')[1];
        const categoryA1 = subcategoryOptions.querySelectorAll('.select .option')[0];
        await fireEvent.mouseUp(categoryA1);

        // set a message
        message.value = 'just because';
        await fireEvent.input(message);

        // submit
        await fireEvent.click(submitButton);

        // Check the calculated extra_time
        expect(apiModule.postAcs.mock.calls[0][0]).toMatchObject([
            {
                action: 'extendTime',
                delivery_execution_id: '1',
                extra_time: 30, // 20 + 10
                sub: 'user1',
                userName: 'User1'
            },
            {
                action: 'extendTime',
                delivery_execution_id: '2',
                extra_time: 20, // 10 + 10
                sub: 'user2',
                userName: 'User2'
            }
        ]);
    });
});
