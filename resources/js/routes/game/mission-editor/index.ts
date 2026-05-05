import { queryParams, type QueryParams } from './../../../wayfinder'
/**
* @see routes/web.php:182
* @route '/game/mission-editor/save'
*/
export const save = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: save.url(options),
    method: 'post',
})

save.definition = {
    methods: ['post'],
    url: '/game/mission-editor/save',
}

/**
* @see routes/web.php:182
* @route '/game/mission-editor/save'
*/
save.url = (options?: { query?: QueryParams, mergeQuery?: QueryParams }) => {
    return save.definition.url + queryParams(options)
}

/**
* @see routes/web.php:182
* @route '/game/mission-editor/save'
*/
save.post = (options?: { query?: QueryParams, mergeQuery?: QueryParams }): {
    url: string,
    method: 'post',
} => ({
    url: save.url(options),
    method: 'post',
})

const missionEditor = {
    save,
}

export default missionEditor