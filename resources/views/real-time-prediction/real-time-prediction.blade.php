@extends('layouts.app')

@section('content')
<style>
    /* Typing cursor animation */
    .textarea-glow:focus {
        border-color: rgba(34, 211, 238, 0.6);
        box-shadow: 0 0 25px rgba(34, 211, 238, 0.2), inset 0 0 15px rgba(34, 211, 238, 0.05);
    }

    /* Pulse ring animation for the submit button */
    @keyframes pulseRing {
        0% { transform: scale(1); opacity: 0.6; }
        100% { transform: scale(1.5); opacity: 0; }
    }

    .btn-predict {
        position: relative;
        overflow: hidden;
    }

    .btn-predict::before {
        content: '';
        position: absolute;
        inset: -2px;
        border-radius: 1rem;
        background: linear-gradient(135deg, #22d3ee, #3b82f6, #a855f7);
        z-index: -1;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .btn-predict:hover::before {
        opacity: 1;
    }

    /* Shimmer loading animation */
    @keyframes shimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }

    .loading-shimmer {
        background: linear-gradient(90deg,
            rgba(34, 211, 238, 0.05) 25%,
            rgba(34, 211, 238, 0.15) 50%,
            rgba(34, 211, 238, 0.05) 75%
        );
        background-size: 200% 100%;
        animation: shimmer 1.5s infinite;
    }

    /* Result card entrance */
    @keyframes slideUp {
        from { opacity: 0; transform: translateY(30px) scale(0.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .result-enter {
        animation: slideUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* Sentiment badge glow */
    .badge-positive {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(52, 211, 153, 0.1));
        border: 1px solid rgba(16, 185, 129, 0.4);
        color: #6ee7b7;
        box-shadow: 0 0 20px rgba(16, 185, 129, 0.15);
    }

    .badge-negative {
        background: linear-gradient(135deg, rgba(244, 63, 94, 0.15), rgba(251, 113, 133, 0.1));
        border: 1px solid rgba(244, 63, 94, 0.4);
        color: #fda4af;
        box-shadow: 0 0 20px rgba(244, 63, 94, 0.15);
    }

    /* Spinner */
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    .spinner {
        animation: spin 0.8s linear infinite;
    }

    /* Character counter fade */
    .char-counter {
        transition: color 0.3s ease;
    }

    /* Floating particles behind the form */
    @keyframes float {
        0%, 100% { transform: translateY(0) rotate(0deg); opacity: 0.3; }
        50% { transform: translateY(-20px) rotate(180deg); opacity: 0.6; }
    }

    .particle {
        position: absolute;
        border-radius: 50%;
        background: rgba(34, 211, 238, 0.15);
        pointer-events: none;
    }

    .particle:nth-child(1) { width: 6px; height: 6px; top: 10%; left: 5%;  animation: float 6s ease-in-out infinite; }
    .particle:nth-child(2) { width: 4px; height: 4px; top: 25%; right: 8%; animation: float 8s ease-in-out 1s infinite; }
    .particle:nth-child(3) { width: 8px; height: 8px; bottom: 15%; left: 12%; animation: float 7s ease-in-out 2s infinite; }
    .particle:nth-child(4) { width: 5px; height: 5px; bottom: 30%; right: 15%; animation: float 9s ease-in-out 0.5s infinite; }
    .particle:nth-child(5) { width: 3px; height: 3px; top: 50%; left: 50%; animation: float 5s ease-in-out 3s infinite; }
</style>

<div class="relative">
    <!-- Floating particles -->
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>

    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-blue-400 to-purple-400">
            Real-Time Prediction
        </h1>
        <p class="text-gray-300 mt-2">
            Masukkan teks komentar untuk menganalisis sentimen secara langsung menggunakan model SVM yang telah dilatih.
        </p>
    </div>

    <!-- Alert Messages -->
    @if(session('error'))
    <div class="mb-6 p-4 rounded-xl border border-red-500/30 bg-red-500/10 text-red-300 text-sm flex items-center gap-3 result-enter">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('error') }}
    </div>
    @endif

    <!-- Two-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        <!-- LEFT: Input Komentar -->
        <form id="predictionForm" action="{{ route('real-time-prediction.predict') }}" method="POST">
            @csrf
            <div class="futuristic-upload-box p-6 h-full flex flex-col">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500/20 to-blue-500/20 border border-cyan-500/30 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-white">Input Komentar</h2>
                        <p class="text-xs text-gray-300 font-medium">Tulis atau tempel teks yang ingin dianalisis</p>
                    </div>
                </div>

                <textarea
                    id="inputText"
                    name="text"
                    rows="8"
                    maxlength="5000"
                    placeholder="Ketik komentar di sini... contoh: 'Pelayanan rumah sakit ini sangat memuaskan dan ramah'"
                    class="w-full flex-1 bg-slate-900/50 border border-gray-700/50 rounded-xl p-4 text-white placeholder-gray-400 resize-none textarea-glow transition-all duration-300 focus:outline-none text-sm leading-relaxed"
                    required
                >{{ old('text', $inputText ?? '') }}</textarea>

                <div class="flex justify-between items-center mt-3">
                    <p class="char-counter text-xs text-gray-300 font-medium">
                        <span id="charCount">0</span> / 5000 karakter
                    </p>
                    <button type="button" id="clearBtn" class="text-xs text-gray-500 hover:text-red-400 transition-colors duration-200 flex items-center gap-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Hapus
                    </button>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-center mt-5">
                    <button
                        type="submit"
                        id="predictBtn"
                        class="btn-predict futuristic-btn-process px-8 py-3 rounded-xl font-semibold text-base flex items-center gap-3 group w-full justify-center"
                    >
                        <span id="btnText" class="flex items-center gap-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                            Analisis Sentimen
                        </span>
                        <span id="btnLoading" class="hidden flex items-center gap-3">
                            <svg class="w-5 h-5 spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Menganalisis...
                        </span>
                    </button>
                </div>
            </div>
        </form>

        <!-- RIGHT: Hasil Prediksi -->
        <div class="futuristic-upload-box p-6 h-full flex flex-col {{ isset($result) ? 'result-enter' : '' }}">

            <!-- Result Header -->
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-purple-500/20 to-pink-500/20 border border-purple-500/30 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-white">Hasil Prediksi</h2>
                    <p class="text-xs text-gray-300 font-medium">
                        {{ isset($result) ? 'Analisis sentimen berhasil dilakukan' : 'Menunggu input untuk dianalisis' }}
                    </p>
                </div>
            </div>

            @isset($result)
                <!-- Sentiment Badge -->
                <div class="flex justify-center mb-6">
                    <div class="px-8 py-4 rounded-2xl text-center {{ $result['label'] === 'Positif' ? 'badge-positive' : 'badge-negative' }}">
                        <div class="flex items-center gap-3 justify-center mb-1">
                            @if($result['label'] === 'Positif')
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            @endif
                            <span class="text-2xl font-bold">{{ $result['label'] }}</span>
                        </div>
                        <p class="text-xs text-white/80 font-medium mt-1">Sentimen terdeteksi</p>
                    </div>
                </div>

                <!-- Details -->
                <div class="space-y-4 flex-1">
                    <!-- Original Text -->
                    <div class="bg-slate-900/40 rounded-xl p-4 border border-gray-700/30">
                        <p class="text-xs text-gray-300 font-bold mb-2 flex items-center gap-2 uppercase tracking-tighter">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Teks Asli
                        </p>
                        <p class="text-sm text-gray-100 leading-relaxed">{{ $result['original'] }}</p>
                    </div>

                    <!-- Processed Text -->
                    <div class="bg-slate-900/40 rounded-xl p-4 border border-gray-700/30">
                        <p class="text-xs text-gray-300 font-bold mb-2 flex items-center gap-2 uppercase tracking-tighter">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Teks Setelah Preprocessing
                        </p>
                        <p class="text-sm text-gray-100 leading-relaxed font-mono">{{ $result['processed'] }}</p>
                    </div>

                    <!-- Breakdown Table -->
                    <div class="bg-slate-900/40 rounded-xl border border-gray-700/30 overflow-hidden flex flex-col">
                        <div class="p-3 border-b border-gray-700/30 bg-slate-800/50 flex justify-between items-center">
                            <p class="text-xs text-cyan-300 font-bold flex items-center gap-2 uppercase tracking-tighter">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                Feature Extraction & Breakdown
                            </p>
                        </div>
                        <div class="max-h-[300px] overflow-y-auto futuristic-scroll">
                            <table class="w-full text-left">
                                <thead class="bg-slate-900/80 sticky top-0 z-10 backdrop-blur-sm">
                                    <tr>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-700/30 w-1/4">Original</th>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-700/30">Processed / Reason</th>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-700/30 text-right w-1/4">TF-IDF Weight</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-700/30">
                                    @foreach($result['breakdown'] as $item)
                                    <tr class="hover:bg-white/[0.02] transition-colors">
                                        <td class="p-3 border-r border-gray-700/30 font-mono text-xs text-gray-400">{{ $item['original'] }}</td>
                                        <td class="p-3 border-r border-gray-700/30">
                                            <div class="flex flex-col gap-0.5">
                                                <span class="font-mono text-xs {{ $item['processed'] === '-' ? 'text-red-400 italic' : ($item['original'] !== $item['processed'] ? 'text-cyan-400 font-bold' : 'text-gray-300') }}">
                                                    {{ $item['processed'] }}
                                                </span>
                                                <span class="text-[9px] uppercase tracking-wider text-gray-500 font-bold">{{ $item['reason'] }}</span>
                                            </div>
                                        </td>
                                        <td class="p-3 text-xs font-mono text-cyan-400 text-right">{!! $item['weight'] !!}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Perhitungan TF-IDF -->
                    <div class="bg-purple-900/20 rounded-xl border border-purple-500/30 overflow-hidden flex flex-col">
                        <div class="p-3 border-b border-purple-500/30 bg-purple-800/20 flex justify-between items-center">
                            <p class="text-xs text-purple-300 font-bold flex items-center gap-2 uppercase tracking-tighter">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                Perhitungan TF-IDF Input
                            </p>
                        </div>
                        <!-- Formula Explanation -->
                        <div class="px-4 pt-3 pb-2 border-b border-white/5">
                            <p class="text-[11px] text-gray-400 mb-2">Rumus perhitungan bobot setiap kata pada input ini:</p>
                            <div class="bg-black/50 p-2 rounded-lg border border-white/5 mb-2 text-center">
                                <p class="text-xs font-mono text-purple-300">TF-IDF(t,d) = TF(t,d) × IDF(t)</p>
                            </div>
                            <ul class="text-[10px] text-gray-500 space-y-1 list-disc list-inside">
                                <li><strong class="text-purple-300">TF(t,d)</strong> = Jumlah kemunculan kata <i>t</i> dalam dokumen input <i>d</i>.</li>
                                <li><strong class="text-purple-300">IDF(t)</strong> = log₁₀(N / df(t)), di mana N = total dokumen latih, df(t) = jumlah dokumen yang mengandung kata <i>t</i>.</li>
                            </ul>
                        </div>
                        <!-- Calculation Table -->
                        <div class="max-h-[250px] overflow-y-auto futuristic-scroll">
                            <table class="w-full text-left">
                                <thead class="bg-purple-900/30 sticky top-0 z-10 backdrop-blur-sm">
                                    <tr>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-purple-500/20">Kata</th>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-purple-500/20 text-center">TF</th>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-purple-500/20 text-center">IDF</th>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-purple-500/20 text-center">TF × IDF</th>
                                        <th class="p-3 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-purple-500/20">Perhitungan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-purple-500/10">
                                    @foreach($result['perhitungan'] as $calc)
                                    <tr class="hover:bg-white/[0.02] transition-colors">
                                        <td class="p-3 border-r border-purple-500/10 font-mono text-xs text-purple-300 font-bold">{{ $calc['word'] }}</td>
                                        <td class="p-3 border-r border-purple-500/10 text-xs font-mono text-gray-300 text-center">{{ $calc['tf'] }}</td>
                                        <td class="p-3 border-r border-purple-500/10 text-xs font-mono text-gray-300 text-center">{{ $calc['idf'] }}</td>
                                        <td class="p-3 border-r border-purple-500/10 text-xs font-mono text-cyan-400 text-center font-bold">{{ $calc['tfidf'] }}</td>
                                        <td class="p-3 text-[10px] font-mono text-gray-500">{{ $calc['tf'] }} × {{ $calc['idf'] }} = {{ $calc['tfidf'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- SVM Decision Calculation -->
                    <div class="bg-indigo-900/20 rounded-xl border border-indigo-500/30 overflow-hidden flex flex-col mt-4">
                        <div class="p-3 border-b border-indigo-500/30 bg-indigo-800/20 flex justify-between items-center">
                            <p class="text-xs text-indigo-300 font-bold flex items-center gap-2 uppercase tracking-tighter">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                Perhitungan Keputusan SVM (Decision Function)
                            </p>
                        </div>
                        <div class="p-4">
                            <!-- Formula -->
                            <p class="text-xs text-gray-300 leading-relaxed mb-3">
                                Linear SVM menghitung skor keputusan menggunakan persamaan <i>hyperplane</i>:
                            </p>
                            <div class="bg-black/50 p-3 rounded-lg border border-white/5 mb-3 text-center">
                                <p class="text-sm font-mono text-cyan-300 tracking-wider">f(x) = (w₁·x₁) + (w₂·x₂) + ... + (wₙ·xₙ) + b</p>
                            </div>
                            <ul class="text-[10px] text-gray-500 space-y-1 list-disc list-inside mb-4">
                                <li><strong class="text-indigo-300">x</strong> = Bobot TF-IDF setiap kata pada input (dari perhitungan di atas).</li>
                                <li><strong class="text-indigo-300">w</strong> = Bobot SVM yang dipelajari dari data latih (<i>training weight</i>).</li>
                                <li><strong class="text-indigo-300">b</strong> = Bias (Intercept) = −ρ (rho) dari model.</li>
                            </ul>

                            @if(isset($result['svm_decision']['terms']))
                            <p class="text-xs text-gray-300 font-medium mb-2">Aturan Klasifikasi (Decision Function):</p>
                            <div class="flex flex-col gap-2 mb-4">
                                <div class="flex items-center gap-3 {{ $result['svm_decision']['class_pos'] === 'Positif' ? 'bg-emerald-500/10 border-emerald-500/20' : 'bg-rose-500/10 border-rose-500/20' }} border p-2 rounded-lg">
                                    <span class="font-mono {{ $result['svm_decision']['class_pos'] === 'Positif' ? 'text-emerald-400' : 'text-rose-400' }} text-xs font-bold w-16">f(x) > 0</span>
                                    <span class="text-[10px] text-gray-300">Skor akhir di atas nol, model mengklasifikasikan sebagai <b class="{{ $result['svm_decision']['class_pos'] === 'Positif' ? 'text-emerald-400' : 'text-rose-400' }}">{{ $result['svm_decision']['class_pos'] ?? 'Positif' }}</b>.</span>
                                </div>
                                <div class="flex items-center gap-3 {{ $result['svm_decision']['class_neg'] === 'Positif' ? 'bg-emerald-500/10 border-emerald-500/20' : 'bg-rose-500/10 border-rose-500/20' }} border p-2 rounded-lg">
                                    <span class="font-mono {{ $result['svm_decision']['class_neg'] === 'Positif' ? 'text-emerald-400' : 'text-rose-400' }} text-xs font-bold w-16">f(x) < 0</span>
                                    <span class="text-[10px] text-gray-300">Skor akhir di bawah nol, model mengklasifikasikan sebagai <b class="{{ $result['svm_decision']['class_neg'] === 'Positif' ? 'text-emerald-400' : 'text-rose-400' }}">{{ $result['svm_decision']['class_neg'] ?? 'Negatif' }}</b>.</span>
                                </div>
                            </div>
                            <!-- Actual Calculation Table -->
                            <div class="max-h-[220px] overflow-y-auto futuristic-scroll mb-3 border border-indigo-500/20 rounded-lg">
                                <table class="w-full text-left">
                                    <thead class="bg-indigo-900/40 sticky top-0 z-10 backdrop-blur-sm">
                                        <tr>
                                            <th class="p-2 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-indigo-500/20">Kata</th>
                                            <th class="p-2 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-indigo-500/20 text-center">w (SVM Weight)</th>
                                            <th class="p-2 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-indigo-500/20 text-center">x (TF-IDF)</th>
                                            <th class="p-2 text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-indigo-500/20 text-center">w × x</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-indigo-500/10">
                                        @foreach($result['svm_decision']['terms'] as $term)
                                        <tr class="hover:bg-white/[0.02] transition-colors">
                                            <td class="p-2 border-r border-indigo-500/10 font-mono text-xs text-indigo-300 font-bold">{{ $term['word'] }}</td>
                                            <td class="p-2 border-r border-indigo-500/10 text-xs font-mono text-gray-300 text-center">{{ $term['w'] }}</td>
                                            <td class="p-2 border-r border-indigo-500/10 text-xs font-mono text-gray-300 text-center">{{ $term['x'] }}</td>
                                            <td class="p-2 text-xs font-mono text-center font-bold {{ $term['wx'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">{{ $term['wx'] > 0 ? '+' : '' }}{{ $term['wx'] }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Final Calculation -->
                            <div class="bg-black/50 rounded-lg border border-white/5 p-3 space-y-2">
                                <div class="flex justify-between items-center text-xs font-mono border-b border-white/5 pb-2">
                                    <span class="text-gray-400">Σ(w·x) = dot product</span>
                                    <span class="text-gray-200 font-bold">{{ $result['svm_decision']['dot'] }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs font-mono border-b border-white/5 pb-2">
                                    <span class="text-gray-400">b (bias) = −ρ = −({{ $result['svm_decision']['rho'] }})</span>
                                    <span class="text-gray-200 font-bold">{{ $result['svm_decision']['bias'] }}</span>
                                </div>
                                <div class="flex justify-between items-center text-sm font-mono pt-1">
                                    <span class="text-indigo-300 font-bold">f(x) = {{ $result['svm_decision']['dot'] }} + ({{ $result['svm_decision']['bias'] }})</span>
                                    <span class="text-lg font-black {{ $result['svm_decision']['fx'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                        = {{ $result['svm_decision']['fx'] }}
                                    </span>
                                </div>
                            </div>

                            <!-- Final Decision -->
                            <div class="mt-3 p-3 rounded-lg {{ $result['svm_decision']['label'] === 'Positif' ? 'bg-emerald-500/10 border border-emerald-500/20' : 'bg-rose-500/10 border border-rose-500/20' }}">
                                <p class="text-xs text-center">
                                    <span class="font-mono {{ $result['svm_decision']['label'] === 'Positif' ? 'text-emerald-400' : 'text-rose-400' }} font-bold">
                                        f(x) = {{ $result['svm_decision']['fx'] }} {{ $result['svm_decision']['fx'] >= 0 ? '≥' : '<' }} 0
                                    </span>
                                    <span class="text-gray-300 mx-2">→</span>
                                    <span class="font-bold text-sm {{ $result['svm_decision']['label'] === 'Positif' ? 'text-emerald-400' : 'text-rose-400' }}">
                                        Sentimen {{ $result['svm_decision']['label'] }}
                                    </span>
                                </p>
                            </div>
                            @elseif(isset($result['svm_decision']['error']))
                            <div class="bg-red-500/10 border border-red-500/20 p-3 rounded-lg">
                                <p class="text-xs text-red-400">Tidak dapat mengekstrak bobot SVM: {{ $result['svm_decision']['error'] }}</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <!-- Empty/Waiting State -->
                <div class="flex-1 flex flex-col items-center justify-center text-center py-8 opacity-60">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 text-gray-600 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    <p class="text-gray-300 text-sm font-bold">Belum ada hasil prediksi</p>
                    <p class="text-gray-400 text-xs mt-1">Masukkan komentar dan klik "Analisis Sentimen"</p>
                </div>
            @endisset
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const textarea = document.getElementById('inputText');
    const charCount = document.getElementById('charCount');
    const clearBtn = document.getElementById('clearBtn');
    const form = document.getElementById('predictionForm');
    const predictBtn = document.getElementById('predictBtn');
    const btnText = document.getElementById('btnText');
    const btnLoading = document.getElementById('btnLoading');

    // Character counter
    function updateCharCount() {
        const len = textarea.value.length;
        charCount.textContent = len;
        if (len > 4500) {
            charCount.parentElement.classList.add('text-amber-400');
            charCount.parentElement.classList.remove('text-gray-500');
        } else {
            charCount.parentElement.classList.remove('text-amber-400');
            charCount.parentElement.classList.add('text-gray-500');
        }
    }
    textarea.addEventListener('input', updateCharCount);
    updateCharCount(); // init

    // Clear button
    clearBtn.addEventListener('click', function () {
        textarea.value = '';
        updateCharCount();
        textarea.focus();
    });

    // Form submit loading state
    form.addEventListener('submit', function () {
        if (textarea.value.trim() === '') return;
        predictBtn.disabled = true;
        btnText.classList.add('hidden');
        btnLoading.classList.remove('hidden');
    });
});
</script>
@endsection
