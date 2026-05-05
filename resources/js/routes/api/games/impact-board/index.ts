import { queryParams, type QueryParams } from './../../../../wayfinder'
/**
* @see routes/web.php:255
* @route '/api/games/{game}/impact-board/place-marker'
*/
export const placeMarker = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: placeMarker.url(args, options),
    method: 'post',
})

placeMarker.definition = {
    methods: ['post'],
    url: '/api/games/{game}/impact-board/place-marker',
}

/**
* @see routes/web.php:255
* @route '/api/games/{game}/impact-board/place-marker'
*/
placeMarker.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { game: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { game: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            game: args[0],
        }
    }

    const parsedArgs = {
        game: typeof args.game === 'object'
        ? args.game.id
        : args.game,
    }

    return placeMarker.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see routes/web.php:255
* @route '/api/games/{game}/impact-board/place-marker'
*/
placeMarker.post = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: placeMarker.url(args, options),
    method: 'post',
})

const impactBoard = {
    placeMarker,
}

export default impactBoard