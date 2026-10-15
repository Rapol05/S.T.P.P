import yaml
R = lambda n: {'$ref': f'#/components/schemas/{n}'}
def resp(desc, schema=None):
    d = {'description': desc}
    if schema: d['content'] = {'application/json': {'schema': schema}}
    return d
E = {c: {'$ref': f'#/components/responses/{n}'} for c, n in
     {'401': 'Unauthenticated', '403': 'Forbidden', '404': 'NotFound', '409': 'Conflict', '422': 'ValidationError'}.items()}
def page(item): return {'type': 'object', 'properties': {'current_page': {'type': 'integer'}, 'per_page': {'type': 'integer'},
    'total': {'type': 'integer'}, 'last_page': {'type': 'integer'}, 'data': {'type': 'array', 'items': R(item)},
    'next_page_url': {'type': 'string', 'nullable': True}}}
def P(n): return {'name': n, 'in': 'path', 'required': True, 'schema': {'type': 'integer'}}
def Q(n, t='string'): return {'name': n, 'in': 'query', 'schema': {'type': t}}
PAGE = Q('page', 'integer')
def body(schema, ex=None):
    c = {'schema': schema}
    if ex: c['example'] = ex
    return {'required': True, 'content': {'application/json': c}}
def op(tag, summary, ok, errs=(), params=(), req=None, secure=True):
    o = {'tags': [tag], 'summary': summary}
    if params: o['parameters'] = list(params)
    if req: o['requestBody'] = req
    if not secure: o['security'] = []
    o['responses'] = dict(ok); [o['responses'].__setitem__(e, E[e]) for e in errs]
    return o
obj = lambda props, req=None: {'type': 'object', 'properties': props, **({'required': req} if req else {})}
S, I = {'type': 'string'}, {'type': 'integer'}
G, T, C = P('genre'), P('track'), P('comment')
paths = {
 '/register': {'post': op('Auth', 'Register a listener or artist', {'201': resp('Created (artists need admin approval)', obj({'message': S, 'user': R('User')}))}, ['422'],
     req=body(R('RegisterRequest'), {'name': 'Jonas', 'email': 'jonas@example.com', 'password': 'secret123', 'role': 'listener'}), secure=False)},
 '/login': {'post': op('Auth', 'Log in, receive bearer token', {'200': resp('Logged in', obj({'token': S, 'user': R('User')})), '401': resp('Invalid credentials', R('Message')), '403': resp('Account not approved', R('Message'))}, ['422'],
     req=body(obj({'email': S, 'password': S}, ['email', 'password']), {'email': 'listener1@musicstream.lt', 'password': 'password'}), secure=False)},
 '/logout': {'post': op('Auth', 'Revoke current token', {'200': resp('Logged out', R('Message'))}, ['401'])},
 '/genres': {
   'get': op('Genres', 'LIST genres (paginated, filter by name)', {'200': resp('Page of genres', page('Genre'))}, ['401'], [Q('search'), PAGE]),
   'post': op('Genres', 'CREATE genre (admin)', {'201': resp('Created', R('Genre'))}, ['401', '403', '422'],
       req=body(obj({'name': S, 'description': S}, ['name']), {'name': 'Hip-Hop', 'description': 'Rap and beats'}))},
 '/genres/{genre}': {
   'get': op('Genres', 'READ genre', {'200': resp('Genre', R('Genre'))}, ['401', '404'], [G]),
   'put': op('Genres', 'UPDATE genre (admin)', {'200': resp('Updated', R('Genre'))}, ['401', '403', '404', '422'], [G], body(obj({'name': S, 'description': S}))),
   'delete': op('Genres', 'DELETE genre (admin, must be empty)', {'204': resp('Deleted, no content')}, ['401', '403', '404', '409'], [G])},
 '/genres/{genre}/tracks': {
   'get': op('Tracks', 'LIST tracks of a genre (paginated, filter title / artist_id)', {'200': resp('Page of tracks', page('Track'))}, ['401', '404'], [G, Q('title'), Q('artist_id', 'integer'), PAGE]),
   'post': op('Tracks', 'CREATE (upload) track in a genre (approved artist)', {'201': resp('Created, awaiting approval', R('Track'))}, ['401', '403', '404', '422'], [G],
       {'required': True, 'content': {'multipart/form-data': {'schema': obj({'title': S, 'description': S, 'audio': {'type': 'string', 'format': 'binary'}}, ['title', 'audio'])}}})},
 '/genres/{genre}/tracks/{track}': {
   'get': op('Tracks', 'READ track', {'200': resp('Track', R('Track'))}, ['401', '404'], [G, T]),
   'put': op('Tracks', 'UPDATE track (owner or admin)', {'200': resp('Updated', R('Track'))}, ['401', '403', '404', '422'], [G, T], body(obj({'title': S, 'description': S, 'genre_id': I}))),
   'delete': op('Tracks', 'DELETE track (owner or admin)', {'200': resp('Deleted', R('Message'))}, ['401', '403', '404'], [G, T])},
 '/genres/{genre}/tracks/{track}/comments': {
   'get': op('Comments', 'LIST comments of a track (paginated, filter search / user_id)', {'200': resp('Page of comments', page('Comment'))}, ['401', '404'], [G, T, Q('search'), Q('user_id', 'integer'), PAGE]),
   'post': op('Comments', 'CREATE comment', {'201': resp('Created', R('Comment'))}, ['401', '404', '422'], [G, T], body(obj({'body': S}, ['body']), {'body': 'Great track!'}))},
 '/genres/{genre}/tracks/{track}/comments/{comment}': {
   'get': op('Comments', 'READ comment', {'200': resp('Comment', R('Comment'))}, ['401', '404'], [G, T, C]),
   'put': op('Comments', 'UPDATE comment (author)', {'200': resp('Updated', R('Comment'))}, ['401', '403', '404', '422'], [G, T, C], body(obj({'body': S}, ['body']))),
   'delete': op('Comments', 'DELETE comment (author or admin)', {'204': resp('Deleted, no content')}, ['401', '403', '404'], [G, T, C])},
 '/tracks': {'get': op('Tracks', 'Flat catalog of approved tracks (filter genre_id, title)', {'200': resp('Page of tracks', page('Track'))}, ['401'], [Q('genre_id', 'integer'), Q('title'), PAGE])},
 '/tracks/{track}/approve': {'patch': op('Admin', 'Approve track (admin)', {'200': resp('Approved', R('Track'))}, ['401', '403', '404'], [T])},
 '/playlists': {
   'get': op('Playlists', 'LIST published playlists (paginated, filter search / user_id)', {'200': resp('Page of playlists', page('Playlist'))}, ['401'], [Q('search'), Q('user_id', 'integer'), PAGE]),
   'post': op('Playlists', 'CREATE playlist', {'201': resp('Created', R('Playlist'))}, ['401', '422'], req=body(obj({'title': S, 'description': S}, ['title']), {'title': 'Road trip', 'description': 'Songs for the road'}))},
 '/playlists/{playlist}': {
   'get': op('Playlists', 'READ playlist with tracks and average rating', {'200': resp('Playlist', R('Playlist'))}, ['401', '403', '404'], [P('playlist')]),
   'put': op('Playlists', 'UPDATE / publish own playlist', {'200': resp('Updated', R('Playlist'))}, ['401', '403', '404', '422'], [P('playlist')], body(obj({'title': S, 'description': S, 'is_published': {'type': 'boolean'}}))),
   'delete': op('Playlists', 'DELETE playlist (owner or admin)', {'204': resp('Deleted, no content')}, ['401', '403', '404'], [P('playlist')])},
 '/playlists/{playlist}/tracks': {'post': op('Playlists', 'Add approved track to own playlist', {'201': resp('Added', R('Playlist'))}, ['401', '403', '404', '409', '422'], [P('playlist')], body(obj({'track_id': I}, ['track_id']), {'track_id': 1}))},
 '/playlists/{playlist}/ratings': {'post': op('Playlists', "Rate another user's published playlist (1-5)", {'200': resp('Rating updated', R('Rating')), '201': resp('Rating created', R('Rating'))}, ['401', '403', '404', '422'], [P('playlist')], body(obj({'score': {'type': 'integer', 'minimum': 1, 'maximum': 5}}, ['score']), {'score': 5}))},
 '/users/{user}': {
   'get': op('Users', 'Profile composed of user, playlists, tracks and statistics', {'200': resp('Profile', R('UserProfile'))}, ['401', '404'], [P('user')]),
   'delete': op('Admin', 'Delete user (admin)', {'204': resp('Deleted, no content')}, ['401', '403', '404', '422'], [P('user')])},
 '/users/{user}/approve': {'patch': op('Admin', 'Approve user registration (admin)', {'200': resp('Approved', R('User'))}, ['401', '403', '404'], [P('user')])},
}
links = {'type': 'object', 'additionalProperties': {'type': 'string', 'format': 'uri'}, 'description': 'Hypermedia links'}
doc = {'openapi': '3.0.3', 'info': {'title': 'MusicStream API', 'version': '2.0.0', 'description': 'REST API. Hierarchy: Genre -> Track -> Comment. Responses contain `_links` (hypermedia).'},
 'servers': [{'url': 'http://localhost:8000/api'}], 'security': [{'bearerAuth': []}], 'paths': paths,
 'components': {'securitySchemes': {'bearerAuth': {'type': 'http', 'scheme': 'bearer'}},
  'responses': {'Unauthenticated': resp('Missing or invalid token', R('Message')), 'Forbidden': resp('Not allowed for this role/user', R('Message')),
    'NotFound': resp('Resource not found (or not inside the given parent)', R('Message')), 'Conflict': resp('Conflict', R('Message')),
    'ValidationError': resp('Validation failed', obj({'message': S, 'errors': {'type': 'object', 'additionalProperties': {'type': 'array', 'items': S}}}))},
  'schemas': {'Message': obj({'message': S}),
   'RegisterRequest': obj({'name': S, 'email': S, 'password': {'type': 'string', 'minLength': 8}, 'role': {'type': 'string', 'enum': ['listener', 'artist']}}, ['name', 'email', 'password', 'role']),
   'User': obj({'id': I, 'name': S, 'email': S, 'role': S, 'is_approved': {'type': 'boolean'}}),
   'UserProfile': obj({'id': I, 'name': S, 'role': S, 'stats': {'type': 'object'}, 'published_playlists': {'type': 'array', 'items': R('Playlist')}, 'tracks': {'type': 'array', 'items': R('Track')}, '_links': links}),
   'Genre': obj({'id': I, 'name': S, 'description': S, 'tracks_count': I, '_links': links}),
   'Track': obj({'id': I, 'genre_id': I, 'user_id': I, 'title': S, 'description': S, 'is_approved': {'type': 'boolean'}, 'audio_url': S, 'comments_count': I, '_links': links}),
   'Comment': obj({'id': I, 'track_id': I, 'user_id': I, 'body': S, 'created_at': S, '_links': links}),
   'Playlist': obj({'id': I, 'user_id': I, 'title': S, 'description': S, 'is_published': {'type': 'boolean'}, 'tracks_count': I, 'ratings_avg_score': {'type': 'number'}, '_links': links}),
   'Rating': obj({'id': I, 'playlist_id': I, 'user_id': I, 'score': I})}}}
yaml.safe_dump(doc, open('openapi.yaml', 'w'), sort_keys=False, allow_unicode=True, width=1000)
print(sum(len(v) for v in paths.values()), 'operations')
