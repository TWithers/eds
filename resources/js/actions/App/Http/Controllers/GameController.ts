import { queryParams, type QueryParams } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\GameController::create
* @see app/Http/Controllers/GameController.php:18
* @route '/games/create'
*/
export const create = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ['get','head'],
    url: '/games/create',
}

/**
* @see \App\Http\Controllers\GameController::create
* @see app/Http/Controllers/GameController.php:18
* @route '/games/create'
*/
create.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::create
* @see app/Http/Controllers/GameController.php:18
* @route '/games/create'
*/
create.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GameController::create
* @see app/Http/Controllers/GameController.php:18
* @route '/games/create'
*/
create.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GameController::store
* @see app/Http/Controllers/GameController.php:23
* @route '/games'
*/
export const store = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ['post'],
    url: '/games',
}

/**
* @see \App\Http\Controllers\GameController::store
* @see app/Http/Controllers/GameController.php:23
* @route '/games'
*/
store.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::store
* @see app/Http/Controllers/GameController.php:23
* @route '/games'
*/
store.post = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GameController::waitingRoom
* @see app/Http/Controllers/GameController.php:66
* @route '/games/{game}/waiting-room'
*/
export const waitingRoom = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: waitingRoom.url(args, options),
    method: 'get',
})

waitingRoom.definition = {
    methods: ['get','head'],
    url: '/games/{game}/waiting-room',
}

/**
* @see \App\Http\Controllers\GameController::waitingRoom
* @see app/Http/Controllers/GameController.php:66
* @route '/games/{game}/waiting-room'
*/
waitingRoom.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return waitingRoom.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::waitingRoom
* @see app/Http/Controllers/GameController.php:66
* @route '/games/{game}/waiting-room'
*/
waitingRoom.get = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: waitingRoom.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GameController::waitingRoom
* @see app/Http/Controllers/GameController.php:66
* @route '/games/{game}/waiting-room'
*/
waitingRoom.head = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: waitingRoom.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GameController::play
* @see app/Http/Controllers/GameController.php:113
* @route '/games/{game}/play'
*/
export const play = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: play.url(args, options),
    method: 'get',
})

play.definition = {
    methods: ['get','head'],
    url: '/games/{game}/play',
}

/**
* @see \App\Http\Controllers\GameController::play
* @see app/Http/Controllers/GameController.php:113
* @route '/games/{game}/play'
*/
play.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return play.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::play
* @see app/Http/Controllers/GameController.php:113
* @route '/games/{game}/play'
*/
play.get = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: play.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GameController::play
* @see app/Http/Controllers/GameController.php:113
* @route '/games/{game}/play'
*/
play.head = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: play.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GameController::start
* @see app/Http/Controllers/GameController.php:90
* @route '/games/{game}/start'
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
    url: '/games/{game}/start',
}

/**
* @see \App\Http\Controllers\GameController::start
* @see app/Http/Controllers/GameController.php:90
* @route '/games/{game}/start'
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
* @see app/Http/Controllers/GameController.php:90
* @route '/games/{game}/start'
*/
start.post = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GameController::join
* @see app/Http/Controllers/GameController.php:83
* @route '/games/join/{joinCode}'
*/
export const join = (args: { joinCode: string | number } | [joinCode: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: join.url(args, options),
    method: 'get',
})

join.definition = {
    methods: ['get','head'],
    url: '/games/join/{joinCode}',
}

/**
* @see \App\Http\Controllers\GameController::join
* @see app/Http/Controllers/GameController.php:83
* @route '/games/join/{joinCode}'
*/
join.url = (args: { joinCode: string | number } | [joinCode: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { joinCode: args }
    }

    if (Array.isArray(args)) {
        args = {
            joinCode: args[0],
        }
    }

    const parsedArgs = {
        joinCode: args.joinCode,
    }

    return join.definition.url
            .replace('{joinCode}', parsedArgs.joinCode.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::join
* @see app/Http/Controllers/GameController.php:83
* @route '/games/join/{joinCode}'
*/
join.get = (args: { joinCode: string | number } | [joinCode: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: join.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GameController::join
* @see app/Http/Controllers/GameController.php:83
* @route '/games/join/{joinCode}'
*/
join.head = (args: { joinCode: string | number } | [joinCode: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: join.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GameController::explore
* @see app/Http/Controllers/GameController.php:252
* @route '/games/{game}/explore'
*/
export const explore = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: explore.url(args, options),
    method: 'get',
})

explore.definition = {
    methods: ['get','head'],
    url: '/games/{game}/explore',
}

/**
* @see \App\Http\Controllers\GameController::explore
* @see app/Http/Controllers/GameController.php:252
* @route '/games/{game}/explore'
*/
explore.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return explore.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::explore
* @see app/Http/Controllers/GameController.php:252
* @route '/games/{game}/explore'
*/
explore.get = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: explore.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GameController::explore
* @see app/Http/Controllers/GameController.php:252
* @route '/games/{game}/explore'
*/
explore.head = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: explore.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GameController::apiCreate
* @see app/Http/Controllers/GameController.php:148
* @route '/api/games'
*/
export const apiCreate = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: apiCreate.url(options),
    method: 'post',
})

apiCreate.definition = {
    methods: ['post'],
    url: '/api/games',
}

/**
* @see \App\Http\Controllers\GameController::apiCreate
* @see app/Http/Controllers/GameController.php:148
* @route '/api/games'
*/
apiCreate.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return apiCreate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::apiCreate
* @see app/Http/Controllers/GameController.php:148
* @route '/api/games'
*/
apiCreate.post = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: apiCreate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GameController::apiJoin
* @see app/Http/Controllers/GameController.php:186
* @route '/api/games/{game}/join'
*/
export const apiJoin = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: apiJoin.url(args, options),
    method: 'post',
})

apiJoin.definition = {
    methods: ['post'],
    url: '/api/games/{game}/join',
}

/**
* @see \App\Http\Controllers\GameController::apiJoin
* @see app/Http/Controllers/GameController.php:186
* @route '/api/games/{game}/join'
*/
apiJoin.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return apiJoin.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::apiJoin
* @see app/Http/Controllers/GameController.php:186
* @route '/api/games/{game}/join'
*/
apiJoin.post = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: apiJoin.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GameController::apiStart
* @see app/Http/Controllers/GameController.php:228
* @route '/api/games/{game}/start'
*/
export const apiStart = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: apiStart.url(args, options),
    method: 'post',
})

apiStart.definition = {
    methods: ['post'],
    url: '/api/games/{game}/start',
}

/**
* @see \App\Http\Controllers\GameController::apiStart
* @see app/Http/Controllers/GameController.php:228
* @route '/api/games/{game}/start'
*/
apiStart.url = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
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

    return apiStart.definition.url
            .replace('{game}', parsedArgs.game.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GameController::apiStart
* @see app/Http/Controllers/GameController.php:228
* @route '/api/games/{game}/start'
*/
apiStart.post = (args: { game: string | { id: string } } | [game: string | { id: string } ] | string | { id: string }, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: apiStart.url(args, options),
    method: 'post',
})

const GameController = { create, store, waitingRoom, play, start, join, explore, apiCreate, apiJoin, apiStart }

export default GameController