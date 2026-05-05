import { queryParams, type QueryParams } from './../../wayfinder'
/**
* @see \Flux\AssetManager::fluxJs
* @see vendor/livewire/flux/src/AssetManager.php:44
* @route '/flux/flux.js'
*/
export const fluxJs = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: fluxJs.url(options),
    method: 'get',
})

fluxJs.definition = {
    methods: ['get','head'],
    url: '/flux/flux.js',
}

/**
* @see \Flux\AssetManager::fluxJs
* @see vendor/livewire/flux/src/AssetManager.php:44
* @route '/flux/flux.js'
*/
fluxJs.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return fluxJs.definition.url + queryParams(options)
}

/**
* @see \Flux\AssetManager::fluxJs
* @see vendor/livewire/flux/src/AssetManager.php:44
* @route '/flux/flux.js'
*/
fluxJs.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: fluxJs.url(options),
    method: 'get',
})

/**
* @see \Flux\AssetManager::fluxJs
* @see vendor/livewire/flux/src/AssetManager.php:44
* @route '/flux/flux.js'
*/
fluxJs.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: fluxJs.url(options),
    method: 'head',
})

/**
* @see \Flux\AssetManager::fluxMinJs
* @see vendor/livewire/flux/src/AssetManager.php:50
* @route '/flux/flux.min.js'
*/
export const fluxMinJs = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: fluxMinJs.url(options),
    method: 'get',
})

fluxMinJs.definition = {
    methods: ['get','head'],
    url: '/flux/flux.min.js',
}

/**
* @see \Flux\AssetManager::fluxMinJs
* @see vendor/livewire/flux/src/AssetManager.php:50
* @route '/flux/flux.min.js'
*/
fluxMinJs.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return fluxMinJs.definition.url + queryParams(options)
}

/**
* @see \Flux\AssetManager::fluxMinJs
* @see vendor/livewire/flux/src/AssetManager.php:50
* @route '/flux/flux.min.js'
*/
fluxMinJs.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: fluxMinJs.url(options),
    method: 'get',
})

/**
* @see \Flux\AssetManager::fluxMinJs
* @see vendor/livewire/flux/src/AssetManager.php:50
* @route '/flux/flux.min.js'
*/
fluxMinJs.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: fluxMinJs.url(options),
    method: 'head',
})

/**
* @see \Flux\AssetManager::editorCss
* @see vendor/livewire/flux/src/AssetManager.php:56
* @route '/flux/editor.css'
*/
export const editorCss = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: editorCss.url(options),
    method: 'get',
})

editorCss.definition = {
    methods: ['get','head'],
    url: '/flux/editor.css',
}

/**
* @see \Flux\AssetManager::editorCss
* @see vendor/livewire/flux/src/AssetManager.php:56
* @route '/flux/editor.css'
*/
editorCss.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return editorCss.definition.url + queryParams(options)
}

/**
* @see \Flux\AssetManager::editorCss
* @see vendor/livewire/flux/src/AssetManager.php:56
* @route '/flux/editor.css'
*/
editorCss.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: editorCss.url(options),
    method: 'get',
})

/**
* @see \Flux\AssetManager::editorCss
* @see vendor/livewire/flux/src/AssetManager.php:56
* @route '/flux/editor.css'
*/
editorCss.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: editorCss.url(options),
    method: 'head',
})

/**
* @see \Flux\AssetManager::editorJs
* @see vendor/livewire/flux/src/AssetManager.php:62
* @route '/flux/editor.js'
*/
export const editorJs = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: editorJs.url(options),
    method: 'get',
})

editorJs.definition = {
    methods: ['get','head'],
    url: '/flux/editor.js',
}

/**
* @see \Flux\AssetManager::editorJs
* @see vendor/livewire/flux/src/AssetManager.php:62
* @route '/flux/editor.js'
*/
editorJs.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return editorJs.definition.url + queryParams(options)
}

/**
* @see \Flux\AssetManager::editorJs
* @see vendor/livewire/flux/src/AssetManager.php:62
* @route '/flux/editor.js'
*/
editorJs.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: editorJs.url(options),
    method: 'get',
})

/**
* @see \Flux\AssetManager::editorJs
* @see vendor/livewire/flux/src/AssetManager.php:62
* @route '/flux/editor.js'
*/
editorJs.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: editorJs.url(options),
    method: 'head',
})

/**
* @see \Flux\AssetManager::editorMinJs
* @see vendor/livewire/flux/src/AssetManager.php:68
* @route '/flux/editor.min.js'
*/
export const editorMinJs = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: editorMinJs.url(options),
    method: 'get',
})

editorMinJs.definition = {
    methods: ['get','head'],
    url: '/flux/editor.min.js',
}

/**
* @see \Flux\AssetManager::editorMinJs
* @see vendor/livewire/flux/src/AssetManager.php:68
* @route '/flux/editor.min.js'
*/
editorMinJs.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return editorMinJs.definition.url + queryParams(options)
}

/**
* @see \Flux\AssetManager::editorMinJs
* @see vendor/livewire/flux/src/AssetManager.php:68
* @route '/flux/editor.min.js'
*/
editorMinJs.get = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'get',
} => ({
    url: editorMinJs.url(options),
    method: 'get',
})

/**
* @see \Flux\AssetManager::editorMinJs
* @see vendor/livewire/flux/src/AssetManager.php:68
* @route '/flux/editor.min.js'
*/
editorMinJs.head = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'head',
} => ({
    url: editorMinJs.url(options),
    method: 'head',
})

const AssetManager = { fluxJs, fluxMinJs, editorCss, editorJs, editorMinJs }

export default AssetManager