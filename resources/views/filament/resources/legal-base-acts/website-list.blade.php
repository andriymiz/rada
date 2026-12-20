<p>Міська рада у своїй діяльності керується Конституцією України, законами України, актами Президента України, Кабінету Міністрів України, Статутом територіальної громади та іншими нормативно-правовими актами.</p>

<p>Основні засади організації та діяльності органів місцевого самоврядування визначені у <a href="https://zakon.rada.gov.ua/laws/show/254%D0%BA/96-%D0%B2%D1%80#Text" target="_blank" rel="noopener noreferrer">розділі XI Конституції України</a> та Законі України <a href="https://zakon.rada.gov.ua/laws/show/280/97-%D0%B2%D1%80#Text" target="_blank" rel="noopener noreferrer">«Про місцеве самоврядування в Україні»</a>.</p>

<p>На цій сторінці зібрано основні нормативно-правові акти, що визначають повноваження, організацію роботи та діяльність міської ради, її органів і посадових осіб.</p>

@forelse ($sections as $section)
    <section>
        <h3>{{ $section['title'] }}</h3>
        <ul>
            @foreach ($section['acts'] as $act)
                <li><a href="{{ $act->url }}" target="_blank" rel="noopener noreferrer">{{ $act->website_title }}</a></li>
            @endforeach
        </ul>
    </section>
@empty
    <p>Записів ще немає.</p>
@endforelse
