/**
 * @typedef {Object} ApiSuccess
 * @property {true} ok
 * @property {*} [data]
 */

/**
 * @typedef {Object} ApiFailure
 * @property {false} ok
 * @property {string} error
 * @property {string} [message]
 * @property {string} [request_id]
 */

/**
 * @typedef {ApiSuccess|ApiFailure} ApiResponse
 */

/**
 * @typedef {Object} AuthUser
 * @property {number} id
 * @property {string} full_name
 * @property {string} username
 * @property {string} email
 * @property {string|null} [phone]
 * @property {string|null} [bio]
 */

/**
 * @typedef {Object} ChatSummary
 * @property {number} id
 * @property {'direct'|'group'|'saved'} chat_type
 * @property {string} [title]
 * @property {string} [other_name]
 * @property {number} [unread_count]
 */

/**
 * @typedef {Object} Message
 * @property {number|string} id
 * @property {number} sender_id
 * @property {string} [body]
 * @property {string} type
 * @property {string} [created_at]
 * @property {string|null} [client_id]
 */

export {};
