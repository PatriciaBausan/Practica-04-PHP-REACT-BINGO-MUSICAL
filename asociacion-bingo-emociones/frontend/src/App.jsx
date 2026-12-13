import { useCallback, useEffect, useRef, useState } from 'react';
import { api, postJson } from './lib/api';
import { EMOCIONES, TEMAS } from './lib/emociones';
import './App.css';

export default function App() {
    const [usuario, setUsuario] = useState(null);
    const [csrf, setCsrf] = useState('');
    const [ruta, setRuta] = useState(window.location.pathname);
    const [vistaAcceso, setVistaAcceso] = useState('login');
    const [correoRegistrado, setCorreoRegistrado] = useState('');
    const [modo, setModo] = useState('simple');
    const [emociones, setEmociones] = useState(['alegria']);
    const [temas, setTemas] = useState([]);
    const [partida, setPartida] = useState(null);
    const [historial, setHistorial] = useState([]);
    const [mensaje, setMensaje] = useState('');
    const [cargando, setCargando] = useState(false);
    const [audioReproduciendo, setAudioReproduciendo] = useState(false);
    const audioRef = useRef(null);

    const navegar = useCallback((destino) => {
        if (window.location.pathname !== destino) {
            window.history.pushState({}, '', destino);
        }
        setRuta(destino);
    }, []);

    const pararAudio = useCallback(() => {
        if (audioRef.current) {
            audioRef.current.pause();
            audioRef.current.currentTime = 0;
            audioRef.current = null;
        }
        setAudioReproduciendo(false);
    }, []);

    const reproducir = useCallback((cancion) => {
        if (!cancion?.audio_path) return;
        pararAudio();
        const audio = new Audio(cancion.audio_path);
        audioRef.current = audio;
        audio.addEventListener('ended', () => {
            if (audioRef.current === audio) {
                audioRef.current = null;
                setAudioReproduciendo(false);
            }
        });
        audio.play()
            .then(() => setAudioReproduciendo(true))
            .catch(() => {
                if (audioRef.current === audio) {
                    audioRef.current = null;
                }
                setAudioReproduciendo(false);
                setMensaje('No se pudo reproducir este audio.');
            });
    }, [pararAudio]);

    const cargarHistorial = useCallback(async () => {
        try {
            const datos = await api('/api/partidas.php');
            setHistorial(datos.games);
        } catch (error) {
            setMensaje(error.message);
        }
    }, []);

    const recargarPartida = useCallback(async (id, csrfToken) => {
        try {
            const datos = await api(`/api/partidas.php?id=${id}`);
            setPartida({
                id: datos.id,
                mode: datos.mode,
                emotions: datos.emotions,
                themes: datos.themes,
                round: datos.round,
                total_draw: datos.total_draw,
                version: datos.version,
                status: datos.status,
                card: datos.songs.filter(song => song.card_position !== null),
                draw: datos.songs,
                current: datos.round > 0
                    ? datos.songs.find(song => song.draw_position === datos.round - 1) ?? null
                    : null
            });
            navegar(`/partida/${id}`);

            if (datos.round === 0) {
                const primera = await postJson('/api/avanzar-partida.php', {
                    game_id: datos.id,
                    version: datos.version
                }, csrfToken);
                setPartida(actual => ({
                    ...actual,
                    round: primera.round,
                    version: primera.version,
                    current: primera.song
                }));
                reproducir(primera.song);
            }
        } catch (error) {
            setMensaje(error.message);
        }
    }, [navegar, reproducir]);

    useEffect(() => {
        function actualizarRuta() {
            setRuta(window.location.pathname);
        }

        window.addEventListener('popstate', actualizarRuta);
        api('/api/sesion.php')
            .then(datos => {
                setUsuario(datos);
                setCsrf(datos.csrf_token);
            })
            .catch(() => {
                setUsuario(null);
                setCsrf('');
            });

        return () => window.removeEventListener('popstate', actualizarRuta);
    }, []);

    useEffect(() => {
        if (!usuario) return;

        const timer = window.setTimeout(() => {
            const match = ruta.match(/^\/partida\/(\d+)$/);
            if (match && String(partida?.id) !== match[1]) {
                recargarPartida(Number(match[1]), csrf);
            } else if (ruta === '/historial') {
                cargarHistorial();
            }
        }, 0);

        return () => window.clearTimeout(timer);
    }, [ruta, usuario, partida?.id, csrf, cargarHistorial, recargarPartida]);

    function cambiarModo(nuevoModo) {
        setModo(nuevoModo);
        setEmociones(nuevoModo === 'simple' ? ['alegria'] : ['alegria', 'energia']);
    }

    function alternarEmocion(slug) {
        setEmociones(actuales => {
            if (modo === 'simple') return [slug];
            if (actuales.includes(slug)) {
                return actuales.filter(valor => valor !== slug);
            }
            if (actuales.length >= 2) {
                return [actuales[1], slug];
            }
            return [...actuales, slug];
        });
    }

    function alternarTema(slug) {
        setTemas(actuales => actuales.includes(slug)
            ? actuales.filter(valor => valor !== slug)
            : [...actuales, slug]
        );
    }

    async function autenticar(evento) {
        evento.preventDefault();
        const formulario = new FormData(evento.currentTarget);
        setCargando(true);
        setMensaje('');

        try {
            const esRegistro = vistaAcceso === 'registro';
            const ruta = esRegistro
                ? '/api/registro.php'
                : '/api/login.php';
            const datos = await postJson(ruta, {
                email: formulario.get('email'),
                password: formulario.get('password'),
                ...(esRegistro ? { alias: formulario.get('alias') } : {})
            });

            if (esRegistro) {
                setCorreoRegistrado(datos.email);
                setVistaAcceso('login');
                setMensaje('Cuenta creada correctamente. Ahora inicia sesión.');
            } else {
                setUsuario(datos);
                setCsrf(datos.csrf_token);
                setMensaje(`Sesión abierta como ${datos.alias}`);
                navegar('/');
            }
        } catch (error) {
            setMensaje(`${error.message}`);
        } finally {
            setCargando(false);
        }
    }

    async function cerrarSesion() {
        try {
            await postJson('/api/logout.php', {}, csrf);
            pararAudio();
            setUsuario(null);
            setCsrf('');
            setPartida(null);
            setHistorial([]);
            setVistaAcceso('login');
            navegar('/');
            setMensaje('Has cerrado sesión');
        } catch (error) {
            setMensaje(error.message);
        }
    }

    async function crearPartida() {
        setCargando(true);
        setMensaje('');
        try {
            const datos = await postJson('/api/partidas.php', {
                mode: modo,
                emotions: emociones,
                themes: temas,
                total_draw: 9,
                request_id: crypto.randomUUID()
            }, csrf);
            const primera = await postJson('/api/avanzar-partida.php', {
                game_id: datos.id,
                version: 1
            }, csrf);
            setPartida({
                id: datos.id,
                mode: datos.mode,
                emotions: datos.emotions,
                themes: datos.themes,
                round: primera.round,
                total_draw: datos.total_draw,
                version: primera.version,
                status: datos.status,
                card: datos.card,
                draw: datos.draw,
                current: primera.song
            });
            navegar(`/partida/${datos.id}`);
            setMensaje('');
            reproducir(primera.song);
        } catch (error) {
            setMensaje(error.message);
        } finally {
            setCargando(false);
        }
    }

    async function avanzar() {
        if (!partida) return;
        try {
            pararAudio();
            const datos = await postJson('/api/avanzar-partida.php', {
                game_id: partida.id,
                version: partida.version
            }, csrf);
            setPartida(actual => ({
                ...actual,
                round: datos.round,
                version: datos.version,
                current: {
                    id: datos.song.origin_id,
                    title: datos.song.title,
                    artist: datos.song.artist,
                    audio_path: datos.song.audio_path,
                    emotion: datos.song.emotion,
                    theme: datos.song.theme
                }
            }));
            reproducir(datos.song);
            setMensaje('');
        } catch (error) {
            if (error.status === 409) await recargarPartida(partida.id, csrf);
            setMensaje(error.message);
        }
    }

    async function marcar(cancion) {
        if (!partida || partida.status === 'bingo') return;
        try {
            const datos = await postJson('/api/marcar-cancion.php', {
                game_id: partida.id,
                song_id: cancion.id,
                version: partida.version
            }, csrf);
            setPartida(actual => ({
                ...actual,
                card: actual.card.map(casilla => casilla.id === cancion.id
                    ? { ...casilla, marcada: true }
                    : casilla
                ),
                version: datos.version,
                status: datos.status
            }));
            setMensaje(datos.bingo || datos.line ? '' : 'Casilla marcada.');
        } catch (error) {
            if (error.status === 409) await recargarPartida(partida.id, csrf);
            setMensaje(error.message);
        }
    }

    if (!usuario) {
        return (
            <main className="pantalla-acceso">
                <section className="acceso-card">
                    <div className="marca-acceso" aria-hidden="true">♫</div>
                    <p className="acceso-kicker">ASOCIACIÓN MUSICAL</p>
                    <h1>Bingo musical</h1>
                    <p className="acceso-descripcion">
                        {vistaAcceso === 'login'
                            ? 'Inicia sesión para continuar con tu partida.'
                            : 'Crea tu cuenta para empezar a jugar.'}
                    </p>

                    <form className="formulario-acceso" onSubmit={autenticar}>
                        {vistaAcceso === 'registro' && (
                            <label>
                                Nombre
                                <input name="alias" autoComplete="nickname" minLength="1" maxLength="30" required />
                            </label>
                        )}
                        <label>
                            Correo electrónico
                            <input
                                name="email"
                                type="email"
                                autoComplete="email"
                                maxLength="254"
                                defaultValue={vistaAcceso === 'login' ? correoRegistrado : ''}
                                required
                            />
                        </label>
                        <label>
                            Contraseña
                            <input
                                name="password"
                                type="password"
                                autoComplete={vistaAcceso === 'login' ? 'current-password' : 'new-password'}
                                minLength={vistaAcceso === 'registro' ? 8 : undefined}
                                maxLength="72"
                                required
                            />
                        </label>
                        <button className="boton-acceso" type="submit" disabled={cargando}>
                            {cargando
                                ? 'Un momento...'
                                : vistaAcceso === 'login' ? 'Iniciar sesión' : 'Crear cuenta'}
                        </button>
                    </form>

                    <p className="cambio-acceso">
                        {vistaAcceso === 'login' ? '¿Todavía no tienes cuenta?' : '¿Ya tienes una cuenta?'}
                        {' '}
                        <button
                            type="button"
                            onClick={() => {
                                setVistaAcceso(vistaAcceso === 'login' ? 'registro' : 'login');
                                setMensaje('');
                            }}
                        >
                            {vistaAcceso === 'login' ? 'Regístrate aquí' : 'Inicia sesión'}
                        </button>
                    </p>
                    {mensaje && <p role="status" className="mensaje">{mensaje}</p>}
                </section>
            </main>
        );
    }

    const idRutaPartida = ruta.match(/^\/partida\/(\d+)$/)?.[1];
    const mostrarPartida = idRutaPartida
        && partida
        && String(partida.id) === idRutaPartida;

    return (
        <main className="app-shell">
            <header className="navbar">
                <button type="button" className="navbar-marca" onClick={() => navegar('/')}>
                    <span aria-hidden="true">♫</span>
                    Bingo musical
                </button>
                <nav aria-label="Navegación principal" className="navbar-enlaces">
                    <button
                        type="button"
                        className={ruta === '/perfil' ? 'activo' : ''}
                        onClick={() => navegar('/perfil')}
                    >
                        Perfil
                    </button>
                    <button
                        type="button"
                        className={ruta === '/historial' ? 'activo' : ''}
                        onClick={() => navegar('/historial')}
                    >
                        Historial
                    </button>
                    <button type="button" className="navbar-salir" onClick={cerrarSesion}>
                        Cerrar sesión
                    </button>
                </nav>
            </header>

            {mensaje && <p role="status" className="mensaje">{mensaje}</p>}

            {ruta === '/perfil' ? (
                <section className="panel pagina-interior">
                    <p className="acceso-kicker">TU CUENTA</p>
                    <h1>Perfil</h1>
                    <dl className="perfil-datos">
                        <div><dt>Nombre</dt><dd>{usuario.alias}</dd></div>
                        <div><dt>Correo electrónico</dt><dd>{usuario.email}</dd></div>
                    </dl>
                    <button type="button" onClick={() => navegar('/')}>Volver al inicio</button>
                </section>
            ) : ruta === '/historial' ? (
                <section className="panel pagina-interior">
                    <p className="acceso-kicker">TUS PARTIDAS</p>
                    <h1>Historial</h1>
                    {historial.length === 0 ? (
                        <p>Aún no has jugado ninguna partida.</p>
                    ) : (
                        <div className="historial">
                            {historial.map(juego => {
                                const emocionesJuego = (juego.emotions ?? []).map(slug =>
                                    EMOCIONES.find(emocion => emocion.slug === slug)?.nombre ?? slug
                                );
                                const nombre = `Bingo ${juego.mode === 'mix' ? 'Mix' : 'Simple'}`
                                    + (emocionesJuego.length ? ` · ${emocionesJuego.join(' + ')}` : '');
                                const temasJuego = (juego.themes ?? []).map(slug =>
                                    TEMAS.find(tema => tema.slug === slug)?.nombre ?? slug
                                );

                                return (
                                    <article className="historial-partida" key={juego.id}>
                                        <div>
                                            <h3>{nombre}</h3>
                                            <p>Partida #{juego.id} · Ronda {juego.round}/{juego.total_draw}</p>
                                            <p>
                                                {juego.marked_songs} casillas marcadas · Estado: {
                                                    juego.status === 'bingo' ? 'Bingo'
                                                        : juego.status === 'linea' ? 'Línea' : 'En curso'
                                                }
                                            </p>
                                            {temasJuego.length > 0 && <p>Temas: {temasJuego.join(', ')}</p>}
                                        </div>
                                        <button type="button" onClick={() => recargarPartida(juego.id, csrf)}>
                                            Abrir partida
                                        </button>
                                    </article>
                                );
                            })}
                        </div>
                    )}
                </section>
            ) : mostrarPartida ? (
                <section className="panel pagina-interior">
                    <div className="estado-partida">
                        <div>
                            <p className="acceso-kicker">PARTIDA #{partida.id}</p>
                            <h1>¡A jugar!</h1>
                        </div>
                        <div className="ronda-estado">
                            <strong>Ronda {partida.round}/{partida.total_draw}</strong>
                            <strong>
                                {partida.status === 'bingo'
                                    ? 'Bingo'
                                    : partida.status === 'linea' ? 'Línea' : 'En curso'}
                            </strong>
                        </div>
                    </div>

                    {(partida.status === 'linea' || partida.status === 'bingo') && (
                        <p className={`premio premio-${partida.status}`} role="status">
                            {partida.status === 'bingo'
                                ? '¡BINGO! Has marcado las 9 casillas.'
                                : '¡LÍNEA! Has completado una fila horizontal.'}
                        </p>
                    )}

                    {partida.current && (
                        <div className="cancion-actual">
                            <button type="button" onClick={() => reproducir(partida.current)} disabled={audioReproduciendo}>
                                Reproducir canción
                            </button>
                            <button type="button" className="secundario" onClick={pararAudio} disabled={!audioReproduciendo}>
                                Parar
                            </button>
                            <button
                                type="button"
                                className="boton-siguiente"
                                onClick={avanzar}
                                disabled={partida.status === 'bingo' || partida.round >= partida.total_draw}
                            >
                                Siguiente
                            </button>
                        </div>
                    )}

                    <div className="carton">
                        {partida.card.map(cancion => (
                            <button
                                type="button"
                                key={cancion.id ?? cancion.origin_id}
                                className={`casilla ${cancion.marcada ? 'marcada' : ''}`}
                                onClick={() => marcar(cancion)}
                                disabled={cancion.marcada || partida.status === 'bingo'}
                            >
                                <strong>{cancion.title}</strong>
                                <span>{cancion.artist}</span>
                                <small>{EMOCIONES.find(item => item.slug === (cancion.emotion_slug ?? cancion.emotion))?.nombre ?? ''}</small>
                            </button>
                        ))}
                    </div>
                    <button type="button" className="boton-volver" onClick={() => navegar('/')}>
                        Volver al inicio
                    </button>
                </section>
            ) : idRutaPartida ? (
                <section className="panel pagina-interior"><p>Cargando partida...</p></section>
            ) : (
                <>
                    <section className="bienvenida">
                        <p className="acceso-kicker">MÚSICA, EMOCIONES Y DIVERSIÓN</p>
                        <h1>Hola, {usuario.alias}.<br />¿Jugamos?</h1>
                        <p>Escucha las canciones, encuentra sus casillas y completa una línea o el cartón.</p>
                    </section>

                    <section className="panel como-jugar">
                        <h2>¿Cómo funciona?</h2>
                        <ol>
                            <li>Elige una emoción o combina dos en el modo Mix.</li>
                            <li>Se preparará un cartón de 9 canciones diferentes.</li>
                            <li>Escucha cada canción y marca su casilla en el cartón.</li>
                            <li>Completa una fila horizontal para hacer línea o marca las 9 para cantar bingo.</li>
                        </ol>
                    </section>

                    <section className="panel configuracion">
                        <h2>Prepara tu partida</h2>
                        <div className="opciones">
                            <fieldset>
                                <legend>Modo</legend>
                                <label><input type="radio" checked={modo === 'simple'} onChange={() => cambiarModo('simple')} /> Simple</label>
                                <label><input type="radio" checked={modo === 'mix'} onChange={() => cambiarModo('mix')} /> Mix</label>
                            </fieldset>

                            <fieldset>
                                <legend>Emociones</legend>
                                {EMOCIONES.map(emocion => (
                                    <label key={emocion.slug} className="chip">
                                        <input type="checkbox" checked={emociones.includes(emocion.slug)} onChange={() => alternarEmocion(emocion.slug)} />
                                        {emocion.nombre}
                                    </label>
                                ))}
                            </fieldset>

                            <fieldset>
                                <legend>Temas (opcional)</legend>
                                {TEMAS.map(tema => (
                                    <label key={tema.slug} className="chip">
                                        <input type="checkbox" checked={temas.includes(tema.slug)} onChange={() => alternarTema(tema.slug)} />
                                        {tema.nombre}
                                    </label>
                                ))}
                            </fieldset>
                        </div>
                        <button
                            type="button"
                            className="boton-jugar"
                            onClick={crearPartida}
                            disabled={cargando || emociones.length !== (modo === 'simple' ? 1 : 2)}
                        >
                            {cargando ? 'Preparando partida...' : 'Jugar'}
                        </button>
                    </section>
                </>
            )}
        </main>
    );
}