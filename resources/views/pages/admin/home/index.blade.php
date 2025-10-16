@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
    <style>
        .arabic-quote {
            font-family: 'Amiri', 'Arial', sans-serif;
            font-size: 1.9rem;
            direction: rtl;
            text-align: right;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .transliteration {
            font-style: italic;
            color: #555;
        }
        .translation {
            color: #777;
        }
        .alert-success {
            font-size: 1.2rem;
        }
    </style>
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <!-- Welcome Message -->
            <div class="alert alert-success">
                {{ $welcomeMessage }}
            </div>

            <div class="col-md-6">
                <div class="panel panel-primary">
                    <div class="panel-heading">
                        <h3 class="panel-title">Surah Al-Fatihah</h3>
                    </div>
                    <div class="panel-body">
                        <blockquote>
                            <p class="arabic-quote">
                                بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ<br>
                                ٱلْحَمْدُ لِلَّهِ رَبِّ ٱلْعَٰلَمِينَ<br>
                                ٱلرَّحْمَٰنِ ٱلرَّحِيمِ<br>
                                مَٰلِكِ يَوْمِ ٱلدِّينِ<br>
                                إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ<br>
                                ٱهْدِنَا ٱلصِّرَٰطَ ٱلْمُسْتَقِيمَ<br>
                                صِرَٰطَ ٱلَّذِينَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ ٱلْمَغْضُوبِ عَلَيْهِمْ وَلَا ٱلضَّالِّينَ
                            </p>
                            <p class="transliteration">
                                Bismillahir-Rahmanir-Rahim<br>
                                Al-hamdu lillahi rabbil-'alamin<br>
                                Ar-Rahmanir-Rahim<br>
                                Maliki yawmiddin<br>
                                Iyyaka na'budu wa iyyaka nasta'in<br>
                                Ihdinas-siratal-mustaqim<br>
                                Siratal-ladhina an'amta 'alayhim ghayril-maghdubi 'alayhim walad-dallin
                            </p>
                            
                            <footer>Surah Al-Fatihah, Verses 1-7 <cite title="Source Title">The Holy Quran</cite></footer>
                        </blockquote>
                        <blockquote class="blockquote-reverse">
                            <p>Recite Al-Fatihah before starting your work to seek Allah's guidance and blessings in managing your responsibilities.</p>
                            <footer>Inspired by <cite title="Source Title">Islamic Teachings</cite></footer>
                        </blockquote>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <!-- Add any custom scripts if needed -->
@endpush