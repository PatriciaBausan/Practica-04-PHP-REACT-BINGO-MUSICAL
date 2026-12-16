import { useEffect, useState } from 'react';
import { obtenerCatalogo } from '../lib/api';
import Cancion from './Cancion';

function Carton() {
    const [canciones, setCanciones] = useState([]);
    const [cargando, setCargando] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        async function cargarCanciones() {
            try {
                setCargando(true);
                setError('');

                const datos = await obtenerCatalogo();

                setCanciones(datos);
            } catch (err) {
                setError(err.message);
            } finally {
                setCargando(false);
            }
        }

        cargarCanciones();
    }, []);

    if (cargando) {
        return <p>Cargando canciones...</p>;
    }

    if (error) {
        return <p className="error">Error: {error}</p>;
    }

    return (
        <section className="carton">
            <h2>Mi catálogo musical</h2>

            {canciones.length === 0 ? (
                <p>No hay canciones disponibles.</p>
            ) : (
                <div className="lista-canciones">
                    {canciones.map((cancion) => (
                        <Cancion
                            key={cancion.id}
                            cancion={cancion}
                        />
                    ))}
                </div>
            )}
        </section>
    );
}

export default Carton;
