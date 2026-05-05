import { queryParams, type QueryParams, validateParameters } from './../../wayfinder'
/**
* @see routes/debug.php:11
* @route '/debug/main-canvas'
*/
export const mainCanvas = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: mainCanvas.url(options),
    method: 'get',
})

mainCanvas.definition = {
    methods: ['get','head'],
    url: '/debug/main-canvas',
}

/**
* @see routes/debug.php:11
* @route '/debug/main-canvas'
*/
mainCanvas.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return mainCanvas.definition.url + queryParams(options)
}

/**
* @see routes/debug.php:11
* @route '/debug/main-canvas'
*/
mainCanvas.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: mainCanvas.url(options),
    method: 'get',
})

/**
* @see routes/debug.php:11
* @route '/debug/main-canvas'
*/
mainCanvas.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: mainCanvas.url(options),
    method: 'head',
})

/**
* @see routes/debug.php:15
* @route '/debug/3d-pieces'
*/
export const 3dPieces = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: 3dPieces.url(options),
    method: 'get',
})

3dPieces.definition = {
    methods: ['get','head'],
    url: '/debug/3d-pieces',
}

/**
* @see routes/debug.php:15
* @route '/debug/3d-pieces'
*/
3dPieces.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return 3dPieces.definition.url + queryParams(options)
}

/**
* @see routes/debug.php:15
* @route '/debug/3d-pieces'
*/
3dPieces.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: 3dPieces.url(options),
    method: 'get',
})

/**
* @see routes/debug.php:15
* @route '/debug/3d-pieces'
*/
3dPieces.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: 3dPieces.url(options),
    method: 'head',
})

/**
* @see routes/debug.php:19
* @route '/debug/2d-pieces'
*/
export const 2dPieces = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: 2dPieces.url(options),
    method: 'get',
})

2dPieces.definition = {
    methods: ['get','head'],
    url: '/debug/2d-pieces',
}

/**
* @see routes/debug.php:19
* @route '/debug/2d-pieces'
*/
2dPieces.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return 2dPieces.definition.url + queryParams(options)
}

/**
* @see routes/debug.php:19
* @route '/debug/2d-pieces'
*/
2dPieces.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: 2dPieces.url(options),
    method: 'get',
})

/**
* @see routes/debug.php:19
* @route '/debug/2d-pieces'
*/
2dPieces.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: 2dPieces.url(options),
    method: 'head',
})

/**
* @see routes/debug.php:23
* @route '/debug/card-animations'
*/
export const cardAnimations = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: cardAnimations.url(options),
    method: 'get',
})

cardAnimations.definition = {
    methods: ['get','head'],
    url: '/debug/card-animations',
}

/**
* @see routes/debug.php:23
* @route '/debug/card-animations'
*/
cardAnimations.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return cardAnimations.definition.url + queryParams(options)
}

/**
* @see routes/debug.php:23
* @route '/debug/card-animations'
*/
cardAnimations.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: cardAnimations.url(options),
    method: 'get',
})

/**
* @see routes/debug.php:23
* @route '/debug/card-animations'
*/
cardAnimations.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: cardAnimations.url(options),
    method: 'head',
})

/**
* @see routes/debug.php:27
* @route '/debug/advanced-card-animations'
*/
export const advancedCardAnimations = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: advancedCardAnimations.url(options),
    method: 'get',
})

advancedCardAnimations.definition = {
    methods: ['get','head'],
    url: '/debug/advanced-card-animations',
}

/**
* @see routes/debug.php:27
* @route '/debug/advanced-card-animations'
*/
advancedCardAnimations.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return advancedCardAnimations.definition.url + queryParams(options)
}

/**
* @see routes/debug.php:27
* @route '/debug/advanced-card-animations'
*/
advancedCardAnimations.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: advancedCardAnimations.url(options),
    method: 'get',
})

/**
* @see routes/debug.php:27
* @route '/debug/advanced-card-animations'
*/
advancedCardAnimations.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: advancedCardAnimations.url(options),
    method: 'head',
})

/**
* @see routes/debug.php:31
* @route '/debug/combined-canvas-test'
*/
export const combinedCanvasTest = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: combinedCanvasTest.url(options),
    method: 'get',
})

combinedCanvasTest.definition = {
    methods: ['get','head'],
    url: '/debug/combined-canvas-test',
}

/**
* @see routes/debug.php:31
* @route '/debug/combined-canvas-test'
*/
combinedCanvasTest.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return combinedCanvasTest.definition.url + queryParams(options)
}

/**
* @see routes/debug.php:31
* @route '/debug/combined-canvas-test'
*/
combinedCanvasTest.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: combinedCanvasTest.url(options),
    method: 'get',
})

/**
* @see routes/debug.php:31
* @route '/debug/combined-canvas-test'
*/
combinedCanvasTest.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: combinedCanvasTest.url(options),
    method: 'head',
})

/**
* @see routes/debug.php:35
* @route '/debug/player-board-test/{color?}'
*/
export const playerBoardTest = (args?: { color?: string | number } | [color: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: playerBoardTest.url(args, options),
    method: 'get',
})

playerBoardTest.definition = {
    methods: ['get','head'],
    url: '/debug/player-board-test/{color?}',
}

/**
* @see routes/debug.php:35
* @route '/debug/player-board-test/{color?}'
*/
playerBoardTest.url = (args?: { color?: string | number } | [color: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { color: args }
    }

    if (Array.isArray(args)) {
        args = {
            color: args[0],
        }
    }

    validateParameters(args, [
        "color",
    ])

    const parsedArgs = {
        color: args?.color,
    }

    return playerBoardTest.definition.url
            .replace('{color?}', parsedArgs.color?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see routes/debug.php:35
* @route '/debug/player-board-test/{color?}'
*/
playerBoardTest.get = (args?: { color?: string | number } | [color: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: playerBoardTest.url(args, options),
    method: 'get',
})

/**
* @see routes/debug.php:35
* @route '/debug/player-board-test/{color?}'
*/
playerBoardTest.head = (args?: { color?: string | number } | [color: string | number ] | string | number, options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: playerBoardTest.url(args, options),
    method: 'head',
})

/**
* @see routes/debug.php:41
* @route '/debug/mission-impact-board'
*/
export const missionImpactBoard = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: missionImpactBoard.url(options),
    method: 'get',
})

missionImpactBoard.definition = {
    methods: ['get','head'],
    url: '/debug/mission-impact-board',
}

/**
* @see routes/debug.php:41
* @route '/debug/mission-impact-board'
*/
missionImpactBoard.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return missionImpactBoard.definition.url + queryParams(options)
}

/**
* @see routes/debug.php:41
* @route '/debug/mission-impact-board'
*/
missionImpactBoard.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: missionImpactBoard.url(options),
    method: 'get',
})

/**
* @see routes/debug.php:41
* @route '/debug/mission-impact-board'
*/
missionImpactBoard.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: missionImpactBoard.url(options),
    method: 'head',
})

const debug = {
    mainCanvas,
    3dPieces,
    2dPieces,
    cardAnimations,
    advancedCardAnimations,
    combinedCanvasTest,
    playerBoardTest,
    missionImpactBoard,
}

export default debug