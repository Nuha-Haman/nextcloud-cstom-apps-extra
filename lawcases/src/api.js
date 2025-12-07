import axios from 'axios'

const api = axios.create({
	baseURL: OC.generateUrl('/apps/lawcases/api/v1'),
})

// Case list
export function fetchCases() {
	return api.get('/cases')
}

// Create case
export function createCase(data) {
	return api.post('/cases', data)
}

// Update case
export function updateCase(id, data) {
	return api.put(`/cases/${id}`, data)
}

// Delete case
export function deleteCase(id) {
	return api.delete(`/cases/${id}`)
}
