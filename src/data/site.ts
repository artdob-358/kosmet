export const clinic = {
  name: 'Клиника КОСМЕТ',
  legalName: 'ООО «Клиника Космет»',
  phone: '+7 (928) 282-82-87',
  phoneHref: 'tel:+79282828287',
  email: 'centrkri@mail.ru',
  address: { street: 'ул. Достоевского, 84/1', city: 'Краснодар', region: 'Краснодарский край' },
  hours: ['Mo-Fr 08:30-18:00', 'Sa 08:30-14:00'],
  license: 'Лицензия № Л041-01126-23/00293887',
  documentsUrl: 'https://kosmet-krasnodar.ru/dokumenty-kliniki-kosmet',
  ogImage: '/img/kosmet-social.webp',
  sameAs: [] as string[],
  metrikaId: '', // ЗАГЛУШКА: подтвердить счётчик для нового сайта
};

export const seo = {
  title: 'Клиника КОСМЕТ в Краснодаре — косметология и дерматология',
  description: 'Клиника КОСМЕТ в Краснодаре на ул. Достоевского, 84/1. Косметология, дерматология, консультации врачей и диагностика. Запись по телефону.',
};
