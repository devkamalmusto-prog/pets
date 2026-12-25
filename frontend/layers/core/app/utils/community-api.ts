import type { Group, Post, PostComment } from '#layers/core/shared/types/community'
import type { Following } from '#layers/core/shared/types/people'

/** What signed-in people do together. */
export const communityApi = {
  follow: endpoint<{ following: boolean }>('community/follow'),
  following: endpoint<Following>('community/following'),
  posts: endpoint<Post>('community/posts'),
  mine: endpoint<Post[]>('community/posts/mine'),
  post: (id: string) => endpoint<Post>(`community/posts/${id}`),
  restore: (id: string) => endpoint<Post>(`community/posts/${id}/restore`),
  purge: (id: string) => endpoint<null>(`community/posts/${id}/purge`),
  react: (id: string) => endpoint<{ reacted: boolean }>(`community/posts/${id}/react`),
  comments: (id: string) => endpoint<PostComment>(`community/posts/${id}/comments`),
  comment: (id: string) => endpoint<null>(`community/comments/${id}`),
  groups: endpoint<Group>('community/groups'),
  join: (id: string) => endpoint<{ joined: boolean }>(`community/groups/${id}/join`),
  reports: endpoint<null>('community/reports'),
}
