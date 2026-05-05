import { queryParams, type QueryParams } from './../../../wayfinder'
import impactBoard from './impact-board'
/**
* @see \App\Http\Controllers\GameController::create
* @see app/Http/Controllers/GameController.php:148
* @route '/api/games'
*/
export const create = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: create.url(options),
    method: 'post',
})

create.definition = {
    methods: ['post'],
    url: '/api/games',
}

/**
* @see \App\Http\Controllers\GameController::create
* @see app/Http/Controllers/GameController.php:148
* @route '/api/games'
*/
create.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::create
* @see app/Http/Controllers/GameController.php:148
* @route '/api/games'
*/
create.post = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: create.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GameController::join
* @see app/Http/Controllers/GameController.php:186
* @route '/api/games/{game}/join'
*/
export const join = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: join.url(args, options),
    method: 'post',
})

join.definition = {
    methods: ['post'],
    url: '/api/games/{game}/join',
}

/**
* @see \App\Http\Controllers\GameController::join
* @see app/Http/Controllers/GameController.php:186
* @route '/api/games/{game}/join'
*/
join.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return join.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::join
* @see app/Http/Controllers/GameController.php:186
* @route '/api/games/{game}/join'
*/
join.post = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: join.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GameController::start
* @see app/Http/Controllers/GameController.php:228
* @route '/api/games/{game}/start'
*/
export const start = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ['post'],
    url: '/api/games/{game}/start',
}

/**
* @see \App\Http\Controllers\GameController::start
* @see app/Http/Controllers/GameController.php:228
* @route '/api/games/{game}/start'
*/
start.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return start.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::start
* @see app/Http/Controllers/GameController.php:228
* @route '/api/games/{game}/start'
*/
start.post = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see routes/web.php:231
* @route '/api/games/{game}/impact-board'
*/
export const impactBoard = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: impactBoard.url(args, options),
    method: 'get',
})

impactBoard.definition = {
    methods: ['get','head'],
    url: '/api/games/{game}/impact-board',
}

/**
* @see routes/web.php:231
* @route '/api/games/{game}/impact-board'
*/
impactBoard.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return impactBoard.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see routes/web.php:231
* @route '/api/games/{game}/impact-board'
*/
impactBoard.get = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: impactBoard.url(args, options),
    method: 'get',
})

/**
* @see routes/web.php:231
* @route '/api/games/{game}/impact-board'
*/
impactBoard.head = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: impactBoard.url(args, options),
    method: 'head',
})

const games = {
    create,
    join,
    start,
    impactBoard,
}

export default games