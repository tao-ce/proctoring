// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * @typedef {Object} DeliveryExecution
 * @property {String} id - deliveryExecutionId
 * @property {Object} delivery
 * @property {String} delivery.id
 * @property {'initial'|'interacting'|'suspended'|'closed'|'terminated'|'cancelled'} status - status from backend
 * @property {String} [startTs] - timestamp, when user started taking the delivery (ISO format)
 * @property {String} [endTs] - timestamp, when delivery was ended (ISO format)
 */

/**
 * @typedef {Object} TimerData
 * @property {Number} maxTime - original time limit, in ms
 * @property {Number} maxTimeRemaining - time left which test-taker can still use, in ms
 */

/**
 * @typedef {Object} TimersData
 * @property {TimerData?} test - if timer on test level
 * @property {TimerData?} part - if timer on current test part
 * @property {TimerData?} section - if timer on current section
 * @property {TimerData?} item - if timer on current item
 * @property {TimerData?} extra - if extra time was given by proctor
 */

/**
 * @typedef {Object} Interaction - Data representing current state of a test-taker session
 * @property {?String} resourceLinkId – Original assessment resource link identifier
 * @property {DeliveryExecution} deliveryExecution
 * @property {Number} answered - number of questions user has answered
 * @property {Number} flagged - number of questions user has flagged (bookmarked)
 * @property {String} ipAddress
 * @property {Object} position
 * @property {Number} position.item - user's current position (item) in the test
 * @property {Number} position.total - total items in the test
 * @property {Number} progressPercentage - from 0 to 100
 * @property {Number} questions - number of questions in the test
 * @property {Number} questionsViewed - number of questions user has viewed
 * @property {String} tenantId
 * @property {String} title - delivery title
 * @property {Object} user
 * @property {String} user.id
 * @property {String} user.name
 * @property {String} user.sourcedId
 * @property {Number} viewed - number of questions user has viewed
 * @property {Boolean} isTimerExists - does delivery has timers anywhere, not only on current position
 * @property {TimersData} timers - timers applied to current position
 * @property {String} positionLabel - short text describing user's position ("1/2")
 * @property {String} positionLabelSr - speakable text describing user's position ("item 1 of 2")
 * @property {String} currentTimerLevel - among the timers running on current user's position, level of the timer with the smallest remaining time
 * @property {String|null} locale - locale chosen by user, only for multilanguage (translated) deliveries; `null` for other deliveries
 */

/**
 * @typedef {Object} ACSInteraction - Data in message sent between Proctoring & Delivery engines
 * @property {String} resource_link_id - Original assessment resource link identifier
 * @property {String} delivery_execution_id
 * @property {String} userName
 * @property {String} sub - user's 'sub' claim (LTI)
 * @property {'report'|'terminate'|'reopen'|'pause'|'resume'|'update'|'reset'} action
 * @property {Date} incident_time - in ISO format
 * @property {Boolean} [incident_time_manual] - true if time was manually set
 * @property {Number} [reason_code]
 * @property {String?} [reason_msg]
 */

/**
 * @typedef {ACSInteraction[]} ACSPayload - Multiple ACSInteractions
 */

export const Types = {};
