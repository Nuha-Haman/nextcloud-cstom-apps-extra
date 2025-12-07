// src/services/casesApi.js
import axios from '@nextcloud/axios'
import { generateOcsUrl } from '@nextcloud/router'

/**
 * Helper to build our OCS URLs, e.g.
 * /ocs/v2.php/apps/lawcases/api/v1/cases
 * @param path
 */
function ocsUrl(path) {
	return generateOcsUrl(`apps/lawcases${path}`)
}

/**
 * Fetch list of cases for the grid
 * @param params
 */
export async function fetchCases(params = {}) {
	const url = ocsUrl('/api/v1/cases')

	try {
		const response = await axios.get(url, {
			params,
			headers: {
				'OCS-APIREQUEST': 'true',
			},
		})

		// OCS API returns data in ocs.data format
		if (response.data && response.data.ocs && response.data.ocs.data) {
			return response.data.ocs.data.cases || []
		}
		// Fallback for direct data (in case OCS wrapper is not used)
		if (response.data && response.data.cases) {
			return response.data.cases
		}
		return []
	} catch (error) {
		console.error('Failed to fetch cases:', error)
		// Return empty array on error so UI doesn't break
		return []
	}
}

/**
 * Fetch single case details for sidebar tabs
 * @param id
 */
export async function fetchCase(id) {
	const url = ocsUrl(`/api/v1/cases/${id}`)

	try {
		const response = await axios.get(url, {
			headers: {
				'OCS-APIREQUEST': 'true',
			},
		})

		// OCS API returns data in ocs.data format
		if (response.data && response.data.ocs && response.data.ocs.data) {
			return response.data.ocs.data.case || null
		}
		// Fallback for direct data
		if (response.data && response.data.case) {
			return response.data.case
		}
		return null
	} catch (error) {
		console.error('Failed to fetch case:', error)
		// Return null instead of throwing to prevent UI breakage
		return null
	}
}

/**
 * Create new case from form
 * @param payload
 */
export async function createCase(payload) {
	const url = ocsUrl('/api/v1/cases')

	try {
		const response = await axios.post(url, payload, {
			headers: {
				'OCS-APIREQUEST': 'true',
			},
		})

		// OCS API returns data in ocs.data format
		if (response.data && response.data.ocs && response.data.ocs.data) {
			return response.data.ocs.data.case || null
		}
		// Fallback for direct data
		return response.data.case || null
	} catch (error) {
		console.error('Failed to create case:', error)
		throw error
	}
}

/**
 * Update case (e.g., status)
 * @param id
 * @param payload
 */
export async function updateCase(id, payload) {
	const url = ocsUrl(`/api/v1/cases/${id}`)

	try {
		const response = await axios.put(url, payload, {
			headers: {
				'OCS-APIREQUEST': 'true',
			},
		})

		// OCS API returns data in ocs.data format
		if (response.data && response.data.ocs && response.data.ocs.data) {
			return response.data.ocs.data.case || null
		}
		// Fallback for direct data
		return response.data.case || null
	} catch (error) {
		console.error('Failed to update case:', error)
		throw error
	}
}

/**
 * Delete a case
 * @param id
 */
export async function deleteCase(id) {
	const url = ocsUrl(`/api/v1/cases/${id}`)

	const response = await axios.delete(url, {
		headers: {
			'OCS-APIREQUEST': 'true',
		},
	})

	return response.data
}

/**
 * Fetch user permissions
 */
export async function fetchUserPermissions() {
	const url = ocsUrl('/api/v1/permissions')

	try {
		const response = await axios.get(url, {
			headers: {
				'OCS-APIREQUEST': 'true',
			},
		})

		// OCS API returns data in ocs.data format
		if (response.data && response.data.ocs && response.data.ocs.data) {
			return response.data.ocs.data.permissions || { canEdit: false, canDelete: false }
		}
		// Fallback for direct data
		return response.data.permissions || { canEdit: false, canDelete: false }
	} catch (error) {
		console.error('Failed to fetch permissions:', error)
		return { canEdit: false, canDelete: false }
	}
}

/**
 * Add contact to case
 */
export async function addCaseContact(caseId, contact) {
	const url = ocsUrl(`/api/v1/cases/${caseId}/contacts`)

	const response = await axios.post(url, contact, {
		headers: {
			'OCS-APIREQUEST': 'true',
		},
	})

	return response.data
}

/**
 * Remove contact from case
 */
export async function removeCaseContact(caseId, contactId) {
	const url = ocsUrl(`/api/v1/cases/${caseId}/contacts/${contactId}`)

	const response = await axios.delete(url, {
		headers: {
			'OCS-APIREQUEST': 'true',
		},
	})

	return response.data
}

/**
 * Add calendar event to case
 */
export async function addCaseEvent(caseId, event) {
	const url = ocsUrl(`/api/v1/cases/${caseId}/events`)

	const response = await axios.post(url, event, {
		headers: {
			'OCS-APIREQUEST': 'true',
		},
	})

	return response.data
}

/**
 * Remove calendar event from case
 */
export async function removeCaseEvent(caseId, eventId) {
	const url = ocsUrl(`/api/v1/cases/${caseId}/events/${eventId}`)

	const response = await axios.delete(url, {
		headers: {
			'OCS-APIREQUEST': 'true',
		},
	})

	return response.data
}

/**
 * Fetch case events
 */
export async function fetchCaseEvents(caseId) {
	const url = ocsUrl(`/api/v1/cases/${caseId}/events`)

	const response = await axios.get(url, {
		headers: {
			'OCS-APIREQUEST': 'true',
		},
	})

	return response.data.events || []
}

/**
 * Add document to case
 */
export async function addCaseDocument(caseId, file) {
	const url = ocsUrl(`/api/v1/cases/${caseId}/documents`)
	const formData = new FormData()
	formData.append('file', file)

	const response = await axios.post(url, formData, {
		headers: {
			'OCS-APIREQUEST': 'true',
			'Content-Type': 'multipart/form-data',
		},
	})

	return response.data
}

/**
 * Remove document from case
 */
export async function removeCaseDocument(caseId, documentId) {
	const url = ocsUrl(`/api/v1/cases/${caseId}/documents/${documentId}`)

	const response = await axios.delete(url, {
		headers: {
			'OCS-APIREQUEST': 'true',
		},
	})

	return response.data
}
