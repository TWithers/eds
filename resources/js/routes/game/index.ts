import { queryParams, type QueryParams } from './../../wayfinder'
import boardEditor from './board-editor'
import missionEditor from './mission-editor'
/**
* @see routes/web.php:55
* @route '/game/ocean-board'
*/
export const oceanBoard = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: oceanBoard.url(options),
    method: 'get',
})

oceanBoard.definition = {
    methods: ['get','head'],
    url: '/game/ocean-board',
}

/**
* @see routes/web.php:55
* @route '/game/ocean-board'
*/
oceanBoard.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return oceanBoard.definition.url + queryParams(options)
}

/**
* @see routes/web.php:55
* @route '/game/ocean-board'
*/
oceanBoard.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: oceanBoard.url(options),
    method: 'get',
})

/**
* @see routes/web.php:55
* @route '/game/ocean-board'
*/
oceanBoard.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: oceanBoard.url(options),
    method: 'head',
})

/**
* @see routes/web.php:59
* @route '/game/board-editor'
*/
export const boardEditor = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: boardEditor.url(options),
    method: 'get',
})

boardEditor.definition = {
    methods: ['get','head'],
    url: '/game/board-editor',
}

/**
* @see routes/web.php:59
* @route '/game/board-editor'
*/
boardEditor.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return boardEditor.definition.url + queryParams(options)
}

/**
* @see routes/web.php:59
* @route '/game/board-editor'
*/
boardEditor.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: boardEditor.url(options),
    method: 'get',
})

/**
* @see routes/web.php:59
* @route '/game/board-editor'
*/
boardEditor.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: boardEditor.url(options),
    method: 'head',
})

/**
* @see routes/web.php:63
* @route '/game/impact-board-demo'
*/
export const impactBoardDemo = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: impactBoardDemo.url(options),
    method: 'get',
})

impactBoardDemo.definition = {
    methods: ['get','head'],
    url: '/game/impact-board-demo',
}

/**
* @see routes/web.php:63
* @route '/game/impact-board-demo'
*/
impactBoardDemo.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return impactBoardDemo.definition.url + queryParams(options)
}

/**
* @see routes/web.php:63
* @route '/game/impact-board-demo'
*/
impactBoardDemo.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: impactBoardDemo.url(options),
    method: 'get',
})

/**
* @see routes/web.php:63
* @route '/game/impact-board-demo'
*/
impactBoardDemo.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: impactBoardDemo.url(options),
    method: 'head',
})

/**
* @see routes/web.php:67
* @route '/game/hex-grid-demo'
*/
export const hexGridDemo = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: hexGridDemo.url(options),
    method: 'get',
})

hexGridDemo.definition = {
    methods: ['get','head'],
    url: '/game/hex-grid-demo',
}

/**
* @see routes/web.php:67
* @route '/game/hex-grid-demo'
*/
hexGridDemo.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return hexGridDemo.definition.url + queryParams(options)
}

/**
* @see routes/web.php:67
* @route '/game/hex-grid-demo'
*/
hexGridDemo.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: hexGridDemo.url(options),
    method: 'get',
})

/**
* @see routes/web.php:67
* @route '/game/hex-grid-demo'
*/
hexGridDemo.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: hexGridDemo.url(options),
    method: 'head',
})

/**
* @see routes/web.php:71
* @route '/game/mission-editor'
*/
export const missionEditor = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: missionEditor.url(options),
    method: 'get',
})

missionEditor.definition = {
    methods: ['get','head'],
    url: '/game/mission-editor',
}

/**
* @see routes/web.php:71
* @route '/game/mission-editor'
*/
missionEditor.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return missionEditor.definition.url + queryParams(options)
}

/**
* @see routes/web.php:71
* @route '/game/mission-editor'
*/
missionEditor.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: missionEditor.url(options),
    method: 'get',
})

/**
* @see routes/web.php:71
* @route '/game/mission-editor'
*/
missionEditor.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: missionEditor.url(options),
    method: 'head',
})

const game = {
    oceanBoard,
    boardEditor,
    impactBoardDemo,
    hexGridDemo,
    missionEditor,
}

export default game