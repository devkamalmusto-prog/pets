# بيتي · Pety

لكل حيوان هوية: بطاقة برمز QR، سجل طبي يختمه الطبيب، شجرة عائلة، بلاغات فقدان، تبنٍّ، دليل أطباء ومنظمات، مناسبات ومجتمع.

| المجلد | ماذا فيه |
| --- | --- |
| [`backend`](backend/README.md) | واجهة REST API كاملة: Laravel، موديولات معزولة، PostgreSQL وRedis. |
| [`frontend`](frontend/README.md) | تطبيق واحد للزائر والمالك والطبيب والمنظمة والإدارة: Nuxt وTypeScript. |
| [`screens`](screens/README.md) | تصميم كل واجهة برقم متسلسل، بقياس الويب والتابلت والموبايل، مع رابط ملف صفحتها. |

المشروعان مفصولان كلياً، ويعمل كل منهما على سيرفر مستقل. الرابط الوحيد بينهما هو `NUXT_API_URL`.

## التشغيل

شغّل الـ API أولاً (التفاصيل في [`backend/README.md`](backend/README.md)):

```bash
cd backend && cp .env.example .env && composer setup && php artisan serve
```

ثم التطبيق:

```bash
cd frontend && cp .env.example .env && pnpm install && pnpm dev
```
