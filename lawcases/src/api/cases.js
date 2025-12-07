import axios from '@nextcloud/axios'
import { generateOcsUrl } from '@nextcloud/router'

export async function fetchCases() {
	const url = generateOcsUrl('/apps/lawcases/api/v1/cases')
	const response = await axios.get(url)
	return response.data.data.cases
}

export async function createCase(payload) {
	const url = generateOcsUrl('/apps/lawcases/api/v1/cases')
	const response = await axios.post(url, payload)
	return response.data.data.id
}
