import { queryParams, type QueryParams } from './../../wayfinder'
import games from './games'
/**
* @see routes/web.php:75
* @route '/api/zone-data/{zone}'
*/
export const zoneData = (args: { zone: string | number } | [zone: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: zoneData.url(args, options),
    method: 'get',
})

zoneData.definition = {
    methods: ['get','head'],
    url: '/api/zone-data/{zone}',
}

/**
* @see routes/web.php:75
* @route '/api/zone-data/{zone}'
*/
zoneData.url = (args: { zone: string | number } | [zone: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { zone: args }
    }

    if (Array.isArray(args)) {
        args = {
            zone: args[0],
        }
    }

    const parsedArgs = {
        zone: args.zone,
    }

    return zoneData.definition.url
            .replace('{zone}', parsedArgs.zone.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see routes/web.php:75
* @route '/api/zone-data/{zone}'
*/
zoneData.get = (args: { zone: string | number } | [zone: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: zoneData.url(args, options),
    method: 'get',
})

/**
* @see routes/web.php:75
* @route '/api/zone-data/{zone}'
*/
zoneData.head = (args: { zone: string | number } | [zone: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: zoneData.url(args, options),
    method: 'head',
})

/**
* @see routes/web.php:106
* @route '/api/missions-data'
*/
export const missionsData = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: missionsData.url(options),
    method: 'get',
})

missionsData.definition = {
    methods: ['get','head'],
    url: '/api/missions-data',
}

/**
* @see routes/web.php:106
* @route '/api/missions-data'
*/
missionsData.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return missionsData.definition.url + queryParams(options)
}

/**
* @see routes/web.php:106
* @route '/api/missions-data'
*/
missionsData.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: missionsData.url(options),
    method: 'get',
})

/**
* @see routes/web.php:106
* @route '/api/missions-data'
*/
missionsData.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: missionsData.url(options),
    method: 'head',
})

/**
* @see routes/web.php:122
* @route '/api/ocean-boards-data'
*/
export const oceanBoardsData = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: oceanBoardsData.url(options),
    method: 'get',
})

oceanBoardsData.definition = {
    methods: ['get','head'],
    url: '/api/ocean-boards-data',
}

/**
* @see routes/web.php:122
* @route '/api/ocean-boards-data'
*/
oceanBoardsData.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return oceanBoardsData.definition.url + queryParams(options)
}

/**
* @see routes/web.php:122
* @route '/api/ocean-boards-data'
*/
oceanBoardsData.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: oceanBoardsData.url(options),
    method: 'get',
})

/**
* @see routes/web.php:122
* @route '/api/ocean-boards-data'
*/
oceanBoardsData.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: oceanBoardsData.url(options),
    method: 'head',
})

const api = {
    zoneData,
    missionsData,
    oceanBoardsData,
    games,
}

export default api