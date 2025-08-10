import React, { useState, useEffect } from 'react';
import './Peliculas.css';

const Peliculas = ({ user, onLogout }) => {
  const [peliculas, setPeliculas] = useState([]);
  const [directores, setDirectores] = useState([]);
  const [casasProductoras, setCasasProductoras] = useState([]);
  const [loading, setLoading] = useState(true);
  const [currentPage, setCurrentPage] = useState(1);
const moviesPerPage = 9;
const [searchTerm, setSearchTerm] = useState('');
const [selectedProductora, setSelectedProductora] = useState('');
const [sortPresupuesto, setSortPresupuesto] = useState(''); // '' | 'asc' | 'desc'
  const [showForm, setShowForm] = useState(false);
  let filteredMovies = peliculas.filter(pelicula =>
  pelicula.titulo.toLowerCase().includes(searchTerm.toLowerCase())
);

if (selectedProductora) {
  filteredMovies = filteredMovies.filter(
    pelicula => pelicula.casa_productora_nombre === selectedProductora
  );
}

if (sortPresupuesto) {
  filteredMovies = filteredMovies.slice().sort((a, b) => {
    const presupuestoA = Number(a.presupuesto) || 0;
    const presupuestoB = Number(b.presupuesto) || 0;

    if (sortPresupuesto === 'asc') {
      return presupuestoA - presupuestoB;
    } else if (sortPresupuesto === 'desc') {
      return presupuestoB - presupuestoA;
    }
    return 0;
  });
}
  const [editingMovie, setEditingMovie] = useState(null);
  const [viewMode, setViewMode] = useState('peliculas'); // 'peliculas', 'directores', 'productoras'
  const [formData, setFormData] = useState({
  
    titulo: '',
    director_id: '',
    ano: '',
    genero: '',
    presupuesto: '',
    casa_productora_id: '',
    actores_principales: '',
    descripcion: '',
    imagen_url: ''
  });
   const indexOfLastMovie = currentPage * moviesPerPage;
  const indexOfFirstMovie = indexOfLastMovie - moviesPerPage;
  const currentMovies = filteredMovies.slice(indexOfFirstMovie, indexOfLastMovie);
  const totalPages = Math.ceil(filteredMovies.length / moviesPerPage);

  useEffect(() => {
    fetchPeliculas();
    fetchDirectores();
    fetchCasasProductoras();
  }, []);

  const fetchPeliculas = async () => {
    try {
      const response = await fetch('http://localhost/phpconect/getPeliculas.php');
      const data = await response.json();
      if (data.success) {
        setPeliculas(data.peliculas);
      }
    } catch (error) {
      console.error('Error fetching movies:', error);
    } finally {
      setLoading(false);
    }
  };

  const fetchDirectores = async () => {
    try {
      const response = await fetch('http://localhost/phpconect/getDirectores.php');
      const data = await response.json();
      if (data.success) {
        setDirectores(data.directores);
      }
    } catch (error) {
      console.error('Error fetching directors:', error);
    }
  };

  const fetchCasasProductoras = async () => {
    try {
      const response = await fetch('http://localhost/phpconect/getCasasProductoras.php');
      const data = await response.json();
      if (data.success) {
        setCasasProductoras(data.casas_productoras);
      }
    } catch (error) {
      console.error('Error fetching production companies:', error);
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const url = editingMovie 
      ? 'http://localhost/phpconect/updatePelicula.php'
      : 'http://localhost/phpconect/addPelicula.php';
    
    const dataToSend = editingMovie 
      ? { ...formData, id: editingMovie.id }
      : formData;

    try {
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(dataToSend)
      });

      const data = await response.json();
      if (data.success) {
        fetchPeliculas();
        resetForm();
      }
    } catch (error) {
      console.error('Error saving movie:', error);
    }
  };

  const handleDelete = async (id) => {
    if (window.confirm('¿Estás seguro de eliminar esta película?')) {
      try {
        const response = await fetch('http://localhost/phpconect/deletePelicula.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({ id })
        });

        const data = await response.json();
        if (data.success) {
          fetchPeliculas();
        }
      } catch (error) {
        console.error('Error deleting movie:', error);
      }
    }
  };

  const handleEdit = (pelicula) => {
    setEditingMovie(pelicula);
    setFormData({
      titulo: pelicula.titulo,
      director_id: pelicula.director_id || '',
      ano: pelicula.ano,
      genero: pelicula.genero,
      presupuesto: pelicula.presupuesto || '',
      casa_productora_id: pelicula.casa_productora_id || '',
      actores_principales: pelicula.actores_principales || '',
      descripcion: pelicula.descripcion || '',
      imagen_url: pelicula.imagen_url || ''
    });
    setShowForm(true);
  };

  const resetForm = () => {
    setFormData({
      titulo: '',
      director_id: '',
      ano: '',
      genero: '',
      presupuesto: '',
      casa_productora_id: '',
      actores_principales: '',
      descripcion: '',
      imagen_url: ''
    });
    setEditingMovie(null);
    setShowForm(false);
  };

  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    });
  };

  if (loading) {

    return (
      <div className="loading-container">
        <div className="loading-spinner">🎬</div>
        <p>Cargando películas...</p>
      </div>
    );
  }

  return (
    <div className="peliculas-container">
      <header className="peliculas-header">
        <div className="header-content">
          <h1>🎬 CineApp - Base de Datos de Películas</h1>
          <div className="user-info">
            <span>Bienvenido, {user.nombre}</span>
            <button onClick={onLogout} className="btn-secondary">
              Cerrar Sesión
            </button>
          </div>
        </div>
        
        <div className="navigation-tabs">
          <button 
            onClick={() => setViewMode('peliculas')}
            className={viewMode === 'peliculas' ? 'tab-active' : 'tab-inactive'}
          >
            🎬 Películas ({peliculas.length})
          </button>
          <button 
            onClick={() => setViewMode('directores')}
            className={viewMode === 'directores' ? 'tab-active' : 'tab-inactive'}
          >
            🎭 Directores ({directores.length})
          </button>
          <button 
            onClick={() => setViewMode('productoras')}
            className={viewMode === 'productoras' ? 'tab-active' : 'tab-inactive'}
          >
            🏢 Productoras ({casasProductoras.length})
          </button>
        </div>
        
        {viewMode === 'peliculas' && (
          <div className="header-actions">
            <button 
              onClick={() => setShowForm(!showForm)}
              className="btn-primary add-movie-btn"
            >
              {showForm ? 'Cancelar' : '+ Agregar Película'}
            </button>
          </div>
        )}
      </header>

      {showForm && viewMode === 'peliculas' && (
        <div className="movie-form-container">
          <form onSubmit={handleSubmit} className="movie-form">
            <h3>{editingMovie ? 'Editar Película' : 'Nueva Película'}</h3>
            
            <div className="form-row">
              <input
                type="text"
                name="titulo"
                placeholder="Título"
                value={formData.titulo}
                onChange={handleChange}
                className="form-input"
                required
              />
              <select
                name="director_id"
                value={formData.director_id}
                onChange={handleChange}
                className="form-input"
                required
              >
                <option value="">Seleccionar Director</option>
                {directores.map(director => (
                  <option key={director.id} value={director.id}>
                    {director.nombre} ({director.nacionalidad})
                  </option>
                ))}
              </select>
            </div>

            <div className="form-row">
              <input
                type="number"
                name="ano"
                placeholder="Año"
                value={formData.ano}
                onChange={handleChange}
                className="form-input"
                required
                min="1900"
                max="2030"
              />
              <input
                type="text"
                name="genero"
                placeholder="Género"
                value={formData.genero}
                onChange={handleChange}
                className="form-input"
                required
              />
            </div>

            <div className="form-row">
              <input
                type="number"
                name="presupuesto"
                placeholder="Presupuesto (USD)"
                value={formData.presupuesto}
                onChange={handleChange}
                className="form-input"
                min="0"
                step="0.01"
              />
              <select
                name="casa_productora_id"
                value={formData.casa_productora_id}
                onChange={handleChange}
                className="form-input"
              >
                <option value="">Seleccionar Productora</option>
                {casasProductoras.map(productora => (
                  <option key={productora.id} value={productora.id}>
                    {productora.nombre} ({productora.pais})
                  </option>
                ))}
              </select>
            </div>

            <input
              type="text"
              name="actores_principales"
              placeholder="Actores principales (separados por coma)"
              value={formData.actores_principales}
              onChange={handleChange}
              className="form-input"
            />

            <input
              type="url"
              name="imagen_url"
              placeholder="URL de la imagen (opcional)"
              value={formData.imagen_url}
              onChange={handleChange}
              className="form-input"
            />

            <textarea
              name="descripcion"
              placeholder="Descripción"
              value={formData.descripcion}
              onChange={handleChange}
              className="form-input form-textarea"
              rows="4"
            />

            <div className="form-buttons">
              <button type="submit" className="btn-primary">
                {editingMovie ? 'Actualizar' : 'Agregar'}
              </button>
              <button type="button" onClick={resetForm} className="btn-secondary">
                Cancelar
              </button>
            </div>
          </form>
        </div>
      )}
<div className="search-bar">
  <input
    type="text"
    placeholder=" 🔎Buscar por nombre de película..."
    value={searchTerm}
    onChange={(e) => setSearchTerm(e.target.value)}
  />
</div>

      {/* Vista de Películas */}
{viewMode === 'peliculas' && (
  <>
  
    <div className="filters-container">
      <select
        value={selectedProductora}
        onChange={(e) => setSelectedProductora(e.target.value)}
        className="form-input"
      >
        <option value="">Filtrar por productora 🏠</option>
        {casasProductoras.map((productora) => (
          <option key={productora.id} value={productora.nombre}>
            {productora.nombre}
          </option>
        ))}
      </select>

      <select
        value={sortPresupuesto}
        onChange={(e) => setSortPresupuesto(e.target.value)}
        className="form-input"
      >
        <option value="">Filtrar por presupuesto 💰</option>
        <option value="asc">Presupuesto Ascendente</option>
        <option value="desc">Presupuesto Descendente</option>
      </select>
    </div>
    <div className="movies-grid">
      {peliculas.length === 0 ? (
        <div className="empty-state">
          <h3>No hay películas aún</h3>
          <p>¡Agrega tu primera película para comenzar!</p>
        </div>
      ) : (
        currentMovies.map((pelicula) => (
          <div key={pelicula.id} className="movie-card">
            <div className="movie-image">
              {pelicula.imagen_url ? (
                <img src={pelicula.imagen_url} alt={pelicula.titulo} />
              ) : (
                <div className="movie-placeholder">🎬</div>
              )}
            </div>

            <div className="movie-content">
              <h3>{pelicula.titulo}</h3>
              <p className="movie-director">Dirigida por {pelicula.director_nombre}</p>
              <p className="movie-info">{pelicula.ano} • {pelicula.genero}</p>
              {pelicula.presupuesto_formateado && (
                <p className="movie-budget">Presupuesto: {pelicula.presupuesto_formateado}</p>
              )}
              {pelicula.casa_productora_nombre && (
                <p className="movie-studio">Productora: {pelicula.casa_productora_nombre}</p>
              )}
              {pelicula.actores_principales && (
                <p className="movie-actors">Actores: {pelicula.actores_principales}</p>
              )}
              <p className="movie-description">{pelicula.descripcion}</p>

              <div className="movie-actions">
                <button 
                  onClick={() => handleEdit(pelicula)}
                  className="btn-warning"
                >
                  Editar
                </button>
                <button 
                  onClick={() => handleDelete(pelicula.id)}
                  className="btn-secondary delete-btn"
                >
                  Eliminar
                </button>
              </div>
            </div>
          </div>
        ))
      )}
    </div>

    {/* ✅ Paginación abajo */}
    {totalPages > 1 && (
      <div className="pagination-controls">
        <button 
          disabled={currentPage === 1}
          onClick={() => setCurrentPage(prev => prev - 1)}
        >
          ⬅ Anterior
        </button>

        <span>Página {currentPage} de {totalPages}</span>

        <button 
          disabled={currentPage === totalPages}
          onClick={() => setCurrentPage(prev => prev + 1)}
        >
          Siguiente ➡
        </button>
      </div>
    )}
  </>
)}

      

      {/* Vista de Directores */}
      {viewMode === 'directores' && (
        <div className="directors-grid">
          {directores.map((director) => (
            <div key={director.id} className="director-card">
              <div className="director-info">
                <h3>{director.nombre}</h3>
                <p className="director-nationality">🌍 {director.nacionalidad}</p>
                {director.edad && (
                  <p className="director-age">👤 {director.edad} años</p>
                )}
                <p className="director-movies">🎬 {director.total_peliculas} película(s)</p>
                {director.biografia && (
                  <p className="director-bio">{director.biografia}</p>
                )}
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Vista de Casas Productoras */}
      {viewMode === 'productoras' && (
        <div className="studios-grid">
          {casasProductoras.map((productora) => (
            <div key={productora.id} className="studio-card">
              <div className="studio-info">
                <h3>{productora.nombre}</h3>
                <p className="studio-country">🌍 {productora.pais}</p>
                {productora.fundacion_year && (
                  <p className="studio-founded">📅 Fundada en {productora.fundacion_year}</p>
                )}
                {productora.anos_existencia && (
                  <p className="studio-years">⏰ {productora.anos_existencia} años de existencia</p>
                )}
                <p className="studio-movies">🎬 {productora.total_peliculas} película(s)</p>
                {productora.descripcion && (
                  <p className="studio-description">{productora.descripcion}</p>
                )}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
};

export default Peliculas;