import { useEffect, useRef, useState } from 'react';
import { api, postJson } from './lib/api';
import { EMOCIONES, TEMAS } from './lib/emociones';
import './App.css';

export default function App() {
    const [usuario, setUsuario] = useState(null);
    const [csrf, setCsrf] = useState('');
    const [vistaAcceso, setVistaAcceso] = useState('login');
    const [correoRegistrado, setCorreoRegistrado] = useState('');
    const [modo, setModo] = useState('simple');
    const [emociones, setEmociones] = useState(['calma']);
    const [temas, setTemas] = useState([]);
    const [partida, setPartida] = useState(null);
    const [historial, setHistorial] = useState([]);
    const [mensaje, setMensaje] = useState('');
    const [cargando, setCargando] = useState(false);
    const audioRef = useRef(null);

    useEffect(() => {
        api('/api/sesion.php')
            .then(datos => {
                setUsuario(datos);
                setCsrf(datos.csrf_token);
            })
            .catch(() => {
                setUsuario(null);
                setCsrf('');
            });
    }, []);

    function cambiarModo(nuevoModo) {
        setModo(nuevoModo);
        setEmociones(nuevoModo === 'simple' ? ['calma'] : ['calma', 'energia']);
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
            setUsuario(null);
            setCsrf('');
            setPartida(null);
            setHistorial([]);
        } catch (error) {
            setMensaje(error.message);
        }
    }

    async function cargarHistorial() {
        try {
            const datos = await api('/api/partidas.php');
            setHistorial(datos.games);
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
            setPartida({
                id: datos.id,
                mode: datos.mode,
                emotions: datos.emotions,
                themes: datos.themes,
                round: datos.round,
                total_draw: datos.total_draw,
                version: 1,
                status: datos.status,
                card: datos.card,
                draw: datos.draw,
                current: null
            });
            setMensaje('Partida creada');
        } catch (error) {
            setMensaje(error.message);
        } finally {
            setCargando(false);
        }
    }

    async function recargarPartida(id) {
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
        } catch (error) {
            setMensaje(error.message);
        }
    }

    async function avanzar() {
        if (!partida) return;
        try {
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
        } catch (error) {
            if (error.status === 409) await recargarPartida(partida.id);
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
            setMensaje(datos.bingo ? '¡Bingo!' : datos.line ? '¡Línea!' : 'Casilla marcada');
        } catch (error) {
            if (error.status === 409) await recargarPartida(partida.id);
            setMensaje(error.message);
        }
    }

    function reproducir(cancion) {
        if (!cancion?.audio_path) return;
        if (audioRef.current) audioRef.current.pause();
        const audio = new Audio(cancion.audio_path);
        audioRef.current = audio;
        audio.play().catch(() => setMensaje('El navegador bloqueó la reproducción'));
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

    return (
        <main className="app-shell">
            <header className="cabecera">
                <div>
                    <h1>Bingo musical</h1>
                    <p>Hola, {usuario.alias}</p>
                </div>
                <button type="button" className="secundario" onClick={cerrarSesion}>Cerrar sesión</button>
            </header>

            <section className="panel configuracion">
                <h2>Nueva partida</h2>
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
                        <legend>Temas</legend>
                        {TEMAS.map(tema => (
                            <label key={tema.slug} className="chip">
                                <input type="checkbox" checked={temas.includes(tema.slug)} onChange={() => alternarTema(tema.slug)} />
                                {tema.nombre}
                            </label>
                        ))}
                    </fieldset>
                </div>
                <button type="button" onClick={crearPartida} disabled={cargando || emociones.length !== (modo === 'simple' ? 1 : 2)}>
                    Crear partida
                </button>
            </section>

            {mensaje && <p role="status" className="mensaje">{mensaje}</p>}

            {partida && (
                <section className="panel">
                    <div className="estado-partida">
                        <strong>Ronda {partida.round}/{partida.total_draw}</strong>
                        <strong>Estado: {partida.status}</strong>
                        <button type="button" onClick={avanzar} disabled={partida.status === 'bingo' || partida.round >= partida.total_draw}>
                            Reproducir siguiente
                        </button>
                    </div>

                    {partida.current && (
                        <div className="cancion-actual">
                            <strong>{partida.current.title}</strong>
                            <span>{partida.current.artist}</span>
                            <button type="button" onClick={() => reproducir(partida.current)}>Reproducir / escuchar</button>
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
                </section>
            )}

            <section className="panel">
                <button type="button" onClick={cargarHistorial}>Consultar historial</button>
                {historial.length > 0 && (
                    <div className="historial">
                        {historial.map(juego => (
                            <button type="button" key={juego.id} onClick={() => recargarPartida(juego.id)}>
                                Partida #{juego.id} · Ronda {juego.round}/{juego.total_draw} · {juego.status}
                            </button>
                        ))}
                    </div>
                )}
            </section>
        </main>
    );
}